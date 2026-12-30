<?php
// schedule/pdf_teacher.php
// Generates Professional Teacher Schedule PDF

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';
require_once __DIR__ . '/../includes/SchedulePdf.php';

$db = getDB();

// Input Parameters
$teacherId = (int)($_GET['teacher_id'] ?? ($_GET['id'] ?? 0));
$academicYear = trim($_GET['academic_year'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$week = trim($_GET['week'] ?? '');
$action = trim($_GET['action'] ?? 'preview'); // preview, download, print
$lang = trim($_GET['lang'] ?? ($_SESSION['lang'] ?? 'fr'));
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$isArabic = ($lang === 'ar');

// Verification 1: Valid Teacher
if ($teacherId <= 0) {
    setFlash($isArabic ? 'الأستاذ المحدد غير صحيح.' : 'Professeur non spécifié.', 'danger');
    header('Location: /schedule/teacher.php');
    exit;
}

$stmtTeacher = $db->prepare("SELECT * FROM teachers WHERE id = :id LIMIT 1");
$stmtTeacher->execute([':id' => $teacherId]);
$teacherData = $stmtTeacher->fetch(PDO::FETCH_ASSOC);

if (!$teacherData) {
    setFlash($isArabic ? 'لم يتم العثور على هذا الأستاذ.' : 'Professeur introuvable.', 'danger');
    header('Location: /schedule/teacher.php');
    exit;
}

// Build Query for Teacher Sessions
$sql = "
    SELECT sc.*,
           c.name as class_name, c.level as class_level,
           s.name as subject_name, s.code as subject_code,
           m.name as module_name, m.code as module_code,
           r.name as room_name, r.number as room_number
    FROM schedules sc
    JOIN classes c ON sc.class_id = c.id
    LEFT JOIN subjects s ON sc.subject_id = s.id
    LEFT JOIN modules m ON sc.module_id = m.id
    LEFT JOIN rooms r ON sc.room_id = r.id
    WHERE sc.teacher_id = :teacher_id
";

$params = [':teacher_id' => $teacherId];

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

// Verification 2: Check valid sessions and valid hours
$validSessions = [];
$groupedSessions = [
    'Lundi' => [], 'Mardi' => [], 'Mercredi' => [], 'Jeudi' => [], 'Vendredi' => [], 'Samedi' => []
];

foreach ($rawSessions as $session) {
    $st = substr($session['start_time'], 0, 5);
    $et = substr($session['end_time'], 0, 5);
    
    // Validate start < end
    if (strcmp($st, $et) >= 0) {
        continue;
    }

    $day = $session['day_of_week'];
    if (isset($groupedSessions[$day])) {
        $groupedSessions[$day][] = $session;
        $validSessions[] = $session;
    }
}

// Verification 3: If no sessions, do not generate empty PDF
if (empty($validSessions)) {
    $emptyMessage = $isArabic 
        ? 'لا يوجد أي جدول حصص متاح لهذا الأستاذ / المعايير المحددة.' 
        : 'Aucun emploi du temps disponible pour cette sélection.';
    setFlash($emptyMessage, 'warning');
    header('Location: /schedule/teacher.php?teacher_id=' . $teacherId);
    exit;
}

// Initialize PDF
$autoPrint = ($action === 'print');
$pdf = new SchedulePdf($lang, $autoPrint);

// Load translations for labels
$tr = require __DIR__ . '/../lang/pdf_' . $lang . '.php';

// Prepare Metadata Badges
$teacherFullName = trim($teacherData['first_name'] . ' ' . $teacherData['last_name']);
$title    = $tr['pdf_title_teacher'] ?? ($isArabic ? 'جدول حصص الأستاذ' : 'EMPLOI DU TEMPS DU PROFESSEUR');
$subtitle = ($tr['meta_subtitle_teacher'] ?? ($isArabic ? 'الأستاذ(ة) : ' : 'Professeur : Pr. '))
            . ($tr['prefix_teacher'] ?? ($isArabic ? 'أ. ' : 'Pr. ')) . $teacherFullName;

$meta = [
    ($tr['meta_teacher']  ?? ($isArabic ? 'الأستاذ'        : 'Professeur'))    => ($tr['prefix_teacher'] ?? ($isArabic ? 'أ. ' : 'Pr. ')) . $teacherFullName,
    ($tr['meta_year']     ?? ($isArabic ? 'السنة الدراسية' : 'Année Scolaire')) => !empty($academicYear) ? $academicYear : ACADEMIC_YEAR,
    ($tr['meta_semester'] ?? ($isArabic ? 'الفصل الدراسي' : 'Semestre'))        => !empty($semester) ? $semester : ($tr['meta_semester_all'] ?? ($isArabic ? 'كافة الفصول' : 'Tous')),
];

if (!empty($teacherData['specialty'])) {
    $meta[$tr['meta_specialty'] ?? ($isArabic ? 'التخصص' : 'Spécialité')] = $teacherData['specialty'];
}
if (!empty($week)) {
    $meta[$tr['meta_week'] ?? ($isArabic ? 'الأسبوع' : 'Semaine')] = $week;
}

$pdf->setScheduleDetails($title, $subtitle, $meta);
$pdf->AddPage();

// Render Teacher Table
$pdf->renderTeacherSchedule($groupedSessions);

// Output
$dest      = ($action === 'download') ? 'D' : 'I';
$cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $teacherFullName);
$filename  = ($isArabic ? 'Jadwal_Ostaz_' : 'Emploi_du_temps_Prof_') . $cleanName . ($semester ? '_' . $semester : '') . ($isArabic ? '_AR' : '_FR') . '.pdf';

$pdf->outputSchedule($filename, $dest);
