<?php
// schedule/pdf_student.php
// Generates Individual Student Schedule PDF

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';
require_once __DIR__ . '/../includes/SchedulePdf.php';

$db = getDB();

// Input Parameters
$studentId = (int)($_GET['student_id'] ?? ($_GET['id'] ?? 0));
$academicYear = trim($_GET['academic_year'] ?? '');
$semester = trim($_GET['semester'] ?? '');
$week = trim($_GET['week'] ?? '');
$action = trim($_GET['action'] ?? 'preview'); // preview, download, print
$lang = trim($_GET['lang'] ?? ($_SESSION['lang'] ?? 'fr'));
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$isArabic = ($lang === 'ar');

// Verification 1: Valid Student
if ($studentId <= 0) {
    setFlash($isArabic ? 'الطالب المحدد غير صحيح.' : 'Étudiant non spécifié.', 'danger');
    header('Location: /schedule/student.php');
    exit;
}

$stmtStudent = $db->prepare("SELECT * FROM students WHERE id = :id LIMIT 1");
$stmtStudent->execute([':id' => $studentId]);
$studentData = $stmtStudent->fetch(PDO::FETCH_ASSOC);

if (!$studentData) {
    setFlash($isArabic ? 'لم يتم العثور على بيانات هذا الطالب.' : 'Étudiant introuvable.', 'danger');
    header('Location: /schedule/student.php');
    exit;
}

// Verification 2: Resolve Student's Class / Group
$classId = (int)($studentData['class_id'] ?? 0);

// Fallback: check enrollments table if class_id not directly on student record
if ($classId <= 0) {
    $stmtEnr = $db->prepare("SELECT class_id FROM enrollments WHERE student_id = :sid AND class_id IS NOT NULL AND class_id > 0 ORDER BY id DESC LIMIT 1");
    $stmtEnr->execute([':sid' => $studentId]);
    $classId = (int)$stmtEnr->fetchColumn();
}

if ($classId <= 0) {
    $msg = $isArabic 
        ? 'هذا الطالب غير مسجل في أي فوج أو قسم حالياً.' 
        : "Cet étudiant n'est inscrit dans aucun groupe / classe actif.";
    setFlash($msg, 'warning');
    header('Location: /schedule/student.php?student_id=' . $studentId);
    exit;
}

$stmtClass = $db->prepare("SELECT * FROM classes WHERE id = :id LIMIT 1");
$stmtClass->execute([':id' => $classId]);
$classData = $stmtClass->fetch(PDO::FETCH_ASSOC);

if (!$classData) {
    setFlash($isArabic ? 'فوج الطالب غير موجود في النظام.' : 'Le groupe associé à cet étudiant est introuvable.', 'danger');
    header('Location: /schedule/student.php?student_id=' . $studentId);
    exit;
}

// Verification 3: Query Sessions for Student's Class
$sql = "
    SELECT sc.*,
           t.first_name, t.last_name,
           s.name as subject_name, s.code as subject_code,
           m.name as module_name, m.code as module_code,
           r.name as room_name, r.number as room_number,
           c.name as class_name
    FROM schedules sc
    JOIN classes c ON sc.class_id = c.id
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

// Verification 4: Check valid sessions and valid hours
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

// Verification 5: If no sessions, do not generate empty PDF
if (empty($validSessions)) {
    $emptyMessage = $isArabic 
        ? 'لا يوجد أي جدول حصص متاح لفوج هذا الطالب / المعايير المحددة.' 
        : 'Aucun emploi du temps disponible pour cette sélection.';
    setFlash($emptyMessage, 'warning');
    header('Location: /schedule/student.php?student_id=' . $studentId);
    exit;
}

// Initialize PDF
$autoPrint = ($action === 'print');
$pdf = new SchedulePdf($lang, $autoPrint);

// Load translations for labels
$tr = require __DIR__ . '/../lang/pdf_' . $lang . '.php';

// Prepare Metadata Badges
$studentFullName = trim($studentData['first_name'] . ' ' . $studentData['last_name']);
$title    = $tr['pdf_title_student'] ?? ($isArabic ? 'جدول حصص الطالب' : "EMPLOI DU TEMPS DE L'ÉTUDIANT");
$subtitle = ($tr['meta_subtitle_student'] ?? ($isArabic ? 'الطالب(ة) : ' : 'Étudiant(e) : '))
            . $studentFullName . ' (' . $studentData['matricule'] . ')';

$meta = [
    ($tr['meta_student']   ?? ($isArabic ? 'الطالب'          : 'Étudiant(e)'))      => $studentFullName,
    ($tr['meta_matricule'] ?? ($isArabic ? 'رقم التسجيل'     : 'Matricule'))         => $studentData['matricule'],
    ($tr['meta_class']     ?? ($isArabic ? 'الفوج / القسم'   : 'Groupe / Classe'))   => $classData['name'],
    ($tr['meta_year']      ?? ($isArabic ? 'السنة الدراسية'  : 'Année Scolaire'))    => !empty($academicYear) ? $academicYear : ACADEMIC_YEAR,
    ($tr['meta_semester']  ?? ($isArabic ? 'الفصل الدراسي'   : 'Semestre'))          => !empty($semester) ? $semester : ($tr['meta_semester_all'] ?? ($isArabic ? 'كافة الفصول' : 'Tous')),
];

if (!empty($week)) {
    $meta[$tr['meta_week'] ?? ($isArabic ? 'الأسبوع' : 'Semaine')] = $week;
}

$pdf->setScheduleDetails($title, $subtitle, $meta);
$pdf->AddPage();

// Render Student Table
$pdf->renderStudentSchedule($groupedSessions);

// Output
$dest      = ($action === 'download') ? 'D' : 'I';
$cleanName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $studentFullName);
$filename  = ($isArabic ? 'Jadwal_Talib_' : 'Emploi_du_temps_Etudiant_') . $cleanName . ($semester ? '_' . $semester : '') . ($isArabic ? '_AR' : '_FR') . '.pdf';

$pdf->outputSchedule($filename, $dest);
