<?php
// schedule/pdf_group.php
// Generates Professional Group / Class Schedule PDF

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';
require_once __DIR__ . '/../includes/SchedulePdf.php';

$db = getDB();

// Input Parameters
$classId = (int)($_GET['class_id'] ?? 0);
$academicYear = trim($_GET['academic_year'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$week = trim($_GET['week'] ?? '');
$action = trim($_GET['action'] ?? 'preview'); // preview, download, print
$lang = trim($_GET['lang'] ?? ($_SESSION['lang'] ?? 'fr'));
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$isArabic = ($lang === 'ar');

// Verification 1: Valid Class / Group
if ($classId <= 0) {
    setFlash($isArabic ? 'المجموعة المحددة غير صحيحة.' : 'Groupe / classe non spécifié.', 'danger');
    header('Location: /schedule/index.php');
    exit;
}

$stmtClass = $db->prepare("SELECT * FROM classes WHERE id = :id LIMIT 1");
$stmtClass->execute([':id' => $classId]);
$classData = $stmtClass->fetch(PDO::FETCH_ASSOC);

if (!$classData) {
    setFlash($isArabic ? 'لم يتم العثور على هذا الفوج.' : 'Groupe / classe introuvable.', 'danger');
    header('Location: /schedule/index.php');
    exit;
}

// Build Query with Optional Filters
$sql = "
    SELECT sc.*,
           t.first_name, t.last_name,
           s.name as subject_name, s.code as subject_code,
           m.name as module_name, m.code as module_code,
           r.name as room_name, r.number as room_number
    FROM schedules sc
    LEFT JOIN teachers t ON sc.teacher_id = t.id
    LEFT JOIN subjects s ON sc.subject_id = s.id
    LEFT JOIN modules m ON sc.module_id = m.id
    LEFT JOIN rooms r ON sc.room_id = r.id
    WHERE sc.class_id = :class_id
";

$params = [':class_id' => $classId];

if (!empty($academicYear)) {
    $sql .= " AND sc.academic_year = :academic_year";
    $params[':academic_year'] = $academicYear;
}

if (!empty($semester)) {
    $sql .= " AND sc.semester = :semester";
    $params[':semester'] = $semester;
}

$sql .= "
    ORDER BY 
        CASE sc.day_of_week 
            WHEN 'Lundi' THEN 1 
            WHEN 'Mardi' THEN 2 
            WHEN 'Mercredi' THEN 3 
            WHEN 'Jeudi' THEN 4 
            WHEN 'Vendredi' THEN 5 
            WHEN 'Samedi' THEN 6 
            ELSE 7 
        END ASC, 
        sc.start_time ASC
";

$stmtSessions = $db->prepare($sql);
$stmtSessions->execute($params);
$rawSessions = $stmtSessions->fetchAll(PDO::FETCH_ASSOC);

// Verification 2: Check valid sessions and valid hours (start_time < end_time)
$validSessions = [];
$groupedSessions = [
    'Lundi' => [], 'Mardi' => [], 'Mercredi' => [], 'Jeudi' => [], 'Vendredi' => [], 'Samedi' => []
];

foreach ($rawSessions as $session) {
    $st = substr($session['start_time'], 0, 5);
    $et = substr($session['end_time'], 0, 5);
    
    // Validate that start < end
    if (strcmp($st, $et) >= 0) {
        continue; // skip invalid corrupted sessions
    }

    $day = $session['day_of_week'];
    if (isset($groupedSessions[$day])) {
        $groupedSessions[$day][] = $session;
        $validSessions[] = $session;
    }
}

// Verification 3: If no valid sessions exist, alert user and do not generate empty PDF
if (empty($validSessions)) {
    $emptyMessage = $isArabic 
        ? 'لا يوجد أي جدول حصص متاح لهذه المجموعة / المعايير المحددة.' 
        : 'Aucun emploi du temps disponible pour cette sélection.';
    setFlash($emptyMessage, 'warning');
    header('Location: /schedule/index.php?class_id=' . $classId);
    exit;
}

// Initialize PDF
$autoPrint = ($action === 'print');
$pdf = new SchedulePdf($lang, $autoPrint);

// Load translations for labels
$tr = require __DIR__ . '/../lang/pdf_' . $lang . '.php';

// Prepare Metadata Badges
$title    = $tr['pdf_title_group'] ?? ($isArabic ? 'جدول الحصص الأسبوعي — الفوج / القسم' : 'EMPLOI DU TEMPS — GROUPE / CLASSE');
$subtitle = ($tr['meta_subtitle_group'] ?? ($isArabic ? 'الفوج : ' : 'Groupe / Classe : ')) . $classData['name'];

$meta = [
    ($tr['meta_year']     ?? ($isArabic ? 'السنة الدراسية' : 'Année Scolaire')) => !empty($academicYear) ? $academicYear : ACADEMIC_YEAR,
    ($tr['meta_semester'] ?? ($isArabic ? 'الفصل الدراسي' : 'Semestre'))        => !empty($semester) ? $semester : ($tr['meta_semester_all'] ?? ($isArabic ? 'كافة الفصول' : 'Tous')),
];

if (!empty($week)) {
    $meta[$tr['meta_week'] ?? ($isArabic ? 'الأسبوع' : 'Semaine')] = $week;
}
if (!empty($classData['room'])) {
    $meta[$tr['meta_room_main'] ?? ($isArabic ? 'القاعة الرئيسية' : 'Salle Principale')] = $classData['room'];
}

$pdf->setScheduleDetails($title, $subtitle, $meta);
$pdf->AddPage();

// Render Group Table
$pdf->renderGroupSchedule($groupedSessions);

// Output
$dest     = ($action === 'download') ? 'D' : 'I';
$cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $classData['name']);
$filename  = ($isArabic ? 'Jadwal_Fasil_' : 'Emploi_du_temps_') . $cleanName . ($semester ? '_' . $semester : '') . ($isArabic ? '_AR' : '_FR') . '.pdf';

$pdf->outputSchedule($filename, $dest);
