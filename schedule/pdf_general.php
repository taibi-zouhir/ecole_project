<?php
// schedule/pdf_general.php
// Generates School-wide General Schedule PDF with multiple filters

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';
require_once __DIR__ . '/../includes/SchedulePdf.php';

$db = getDB();

// Input Parameters & Filters
$academicYear = trim($_GET['academic_year'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$week = trim($_GET['week'] ?? '');
$classId = (int)($_GET['class_id'] ?? 0);
$teacherId = (int)($_GET['teacher_id'] ?? 0);
$roomId = (int)($_GET['room_id'] ?? 0);
$subjectId = (int)($_GET['subject_id'] ?? 0);
$action = trim($_GET['action'] ?? 'preview'); // preview, download, print
$lang = trim($_GET['lang'] ?? ($_SESSION['lang'] ?? 'fr'));
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$isArabic = ($lang === 'ar');

// Build SQL Query with Dynamic Filters
$sql = "
    SELECT sc.*,
           c.name as class_name,
           t.first_name, t.last_name,
           s.name as subject_name, s.code as subject_code,
           m.name as module_name, m.code as module_code,
           r.name as room_name, r.number as room_number
    FROM schedules sc
    JOIN classes c ON sc.class_id = c.id
    LEFT JOIN teachers t ON sc.teacher_id = t.id
    LEFT JOIN subjects s ON sc.subject_id = s.id
    LEFT JOIN modules m ON sc.module_id = m.id
    LEFT JOIN rooms r ON sc.room_id = r.id
    WHERE 1=1
";

$params = [];

if (!empty($academicYear)) {
    $sql .= " AND sc.academic_year = :academic_year";
    $params[':academic_year'] = $academicYear;
}

if (!empty($semester)) {
    $sql .= " AND sc.semester = :semester";
    $params[':semester'] = $semester;
}

if ($classId > 0) {
    $sql .= " AND sc.class_id = :class_id";
    $params[':class_id'] = $classId;
}

if ($teacherId > 0) {
    $sql .= " AND sc.teacher_id = :teacher_id";
    $params[':teacher_id'] = $teacherId;
}

if ($roomId > 0) {
    $sql .= " AND sc.room_id = :room_id";
    $params[':room_id'] = $roomId;
}

if ($subjectId > 0) {
    $sql .= " AND sc.subject_id = :subject_id";
    $params[':subject_id'] = $subjectId;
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
        sc.start_time ASC,
        c.name ASC
";

$stmtSessions = $db->prepare($sql);
$stmtSessions->execute($params);
$rawSessions = $stmtSessions->fetchAll(PDO::FETCH_ASSOC);

// Verification: Check valid sessions and valid hours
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

// If no sessions, do not generate empty PDF
if (empty($validSessions)) {
    $emptyMessage = $isArabic 
        ? 'لا يوجد أي جدول حصص متاح لهذه المعايير المحددة.' 
        : 'Aucun emploi du temps disponible pour cette sélection.';
    setFlash($emptyMessage, 'warning');
    header('Location: /schedule/general.php?' . http_build_query($_GET));
    exit;
}

// Initialize PDF
$autoPrint = ($action === 'print');
$pdf = new SchedulePdf($lang, $autoPrint);

// Load translations for labels
$tr = require __DIR__ . '/../lang/pdf_' . $lang . '.php';

// Prepare Metadata Badges
$title    = $tr['pdf_title_general'] ?? ($isArabic ? 'الجدول الزمني العام للمؤسسة' : "EMPLOI DU TEMPS GÉNÉRAL DE L'ÉCOLE");
$subtitle = $isArabic ? 'كافة الفصول والشعب الدراسية' : 'Vue globale de toutes les séances';

$meta = [
    ($tr['meta_year']     ?? ($isArabic ? 'السنة الدراسية' : 'Année Scolaire')) => !empty($academicYear) ? $academicYear : ACADEMIC_YEAR,
    ($tr['meta_semester'] ?? ($isArabic ? 'الفصل الدراسي' : 'Semestre'))        => !empty($semester) ? $semester : ($tr['meta_semester_all'] ?? ($isArabic ? 'كافة الفصول' : 'Tous')),
];

if (!empty($week)) {
    $meta[$tr['meta_week'] ?? ($isArabic ? 'الأسبوع' : 'Semaine')] = $week;
}
if ($classId > 0 && !empty($validSessions[0]['class_name'])) {
    $meta[$isArabic ? 'الفوج المحدد' : 'Filtre Groupe'] = $validSessions[0]['class_name'];
}
if ($teacherId > 0 && !empty($validSessions[0]['first_name'])) {
    $meta[$isArabic ? 'الأستاذ المحدد' : 'Filtre Prof'] = ($tr['prefix_teacher'] ?? ($isArabic ? 'أ. ' : 'Pr. ')) . $validSessions[0]['first_name'] . ' ' . $validSessions[0]['last_name'];
}
if ($roomId > 0 && !empty($validSessions[0]['room_name'])) {
    $meta[$isArabic ? 'القاعة المحددة' : 'Filtre Salle'] = $validSessions[0]['room_name'];
}
if ($subjectId > 0 && !empty($validSessions[0]['subject_name'])) {
    $meta[$isArabic ? 'المادة المحددة' : 'Filtre Matière'] = $validSessions[0]['subject_name'];
}

$pdf->setScheduleDetails($title, $subtitle, $meta);
$pdf->AddPage();

// Render General Table
$pdf->renderGeneralSchedule($groupedSessions);

// Output
$dest     = ($action === 'download') ? 'D' : 'I';
$filename = ($isArabic ? 'Jadwal_Aam_' : 'Emploi_du_temps_General_') . date('Ymd') . ($semester ? '_' . $semester : '') . ($isArabic ? '_AR' : '_FR') . '.pdf';

$pdf->outputSchedule($filename, $dest);
