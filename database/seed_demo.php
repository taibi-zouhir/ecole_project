<?php
// database/seed_demo.php
require_once __DIR__ . '/../config/config.php';

$db = getDB();

// 1. Seed Teachers
$teachersData = [
    ['Prof. Youssef', 'Alami', 'AB123456', '+212661234567', 'y.alami@ecole.ma', 'Casablanca', 'Développement Web & PHP', '2022-09-01', 8500, 'active'],
    ['Prof. Amina', 'Bennani', 'CD789012', '+212662345678', 'a.bennani@ecole.ma', 'Rabat', 'Bases de Données & SQL', '2023-01-15', 7800, 'active'],
    ['Prof. Karim', 'Tazi', 'EF345678', '+212663456789', 'k.tazi@ecole.ma', 'Mohammedia', 'Design UI/UX & CSS', '2023-09-01', 7200, 'active']
];

$stmtTeacher = $db->prepare("INSERT INTO teachers (first_name, last_name, cin, phone, email, address, specialty, hire_date, salary, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($teachersData as $t) {
    $stmtCheck = $db->prepare("SELECT id FROM teachers WHERE cin = ?");
    $stmtCheck->execute([$t[2]]);
    if (!$stmtCheck->fetchColumn()) {
        $stmtTeacher->execute($t);
    }
}

// 2. Seed Classes
$classesData = [
    ['DevWeb-A', 'DW-2025-A', '1ère Année', 'Développement Web Fullstack', '2025-2026', 'Salle A10', 1, 25],
    ['DevWeb-B', 'DW-2025-B', '2ème Année', 'Génie Logiciel', '2025-2026', 'Salle B05', 2, 30]
];

$stmtClass = $db->prepare("INSERT INTO classes (name, code, level, formation, academic_year, room, teacher_id, max_students) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($classesData as $c) {
    $stmtCheck = $db->prepare("SELECT id FROM classes WHERE code = ?");
    $stmtCheck->execute([$c[1]]);
    if (!$stmtCheck->fetchColumn()) {
        $stmtClass->execute($c);
    }
}

// 3. Seed Subjects
$subjectsData = [
    ['HTML & CSS Fundamentals', 'SUB-HTML', 'Bases intégration web responsive', 3, 40, 1],
    ['JavaScript Moderne ES6+', 'SUB-JS', 'Programmation dynamique côté client', 1, 60, 1],
    ['PHP 8 & SQLite PDO', 'SUB-PHP', 'Développement backend sans framework', 1, 80, 1],
    ['Conception Bases de Données SQL', 'SUB-SQL', 'Modélisation relationnelle & requêtes', 2, 50, 2]
];

$stmtSubj = $db->prepare("INSERT INTO subjects (name, code, description, teacher_id, hours, class_id) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($subjectsData as $s) {
    $stmtCheck = $db->prepare("SELECT id FROM subjects WHERE code = ?");
    $stmtCheck->execute([$s[1]]);
    if (!$stmtCheck->fetchColumn()) {
        $stmtSubj->execute($s);
    }
}

// 4. Seed Modules
$stmtMod = $db->prepare("INSERT INTO modules (name, code, description, semester, hours) VALUES (?, ?, ?, ?, ?)");
$stmtCheckMod = $db->prepare("SELECT id FROM modules WHERE code = 'MOD-FRONT'");
$stmtCheckMod->execute();
if (!$stmtCheckMod->fetchColumn()) {
    $stmtMod->execute(['Module Développement Frontend', 'MOD-FRONT', 'HTML, CSS et JavaScript', 'Semestre 1', 100]);
    $modId = $db->lastInsertId();
    $db->exec("INSERT OR IGNORE INTO module_subjects (module_id, subject_id) VALUES ($modId, 1), ($modId, 2)");
}

// 5. Seed Students & Enrollments & Payments
$studentsData = [
    ['ETU-2025-0001', 'Othmane', 'Chraibi', 'BK987654', '2002-05-14', 'male', '+212671112233', 'othmane@student.ma', 'Casablanca', '2025-09-01', 1, 'Développement Web Fullstack', 'active', 12000, 1000, 11000, 4000],
    ['ETU-2025-0002', 'Fatima Zohra', 'El Idrissi', 'CD654321', '2003-08-22', 'female', '+212672223344', 'fz.idrissi@student.ma', 'Rabat', '2025-09-02', 1, 'Développement Web Fullstack', 'active', 12000, 0, 12000, 12000],
    ['ETU-2025-0003', 'Mehdi', 'Mansouri', 'EF112233', '2001-11-05', 'male', '+212673334455', 'm.mansouri@student.ma', 'Mohammedia', '2025-09-03', 2, 'Génie Logiciel', 'active', 15000, 2000, 13000, 5000]
];

foreach ($studentsData as $st) {
    $stmtCheckSt = $db->prepare("SELECT id FROM students WHERE matricule = ?");
    $stmtCheckSt->execute([$st[0]]);
    $existingId = $stmtCheckSt->fetchColumn();

    if (!$existingId) {
        $stmtInsSt = $db->prepare("
            INSERT INTO students (matricule, first_name, last_name, cin, dob, gender, phone, email, address, registration_date, class_id, formation, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtInsSt->execute([$st[0], $st[1], $st[2], $st[3], $st[4], $st[5], $st[6], $st[7], $st[8], $st[9], $st[10], $st[11], $st[12]]);
        $sid = $db->lastInsertId();

        // Create enrollment
        $tot = $st[13];
        $disc = $st[14];
        $fin = $st[15];
        $paid = $st[16];

        $stmtEnr = $db->prepare("
            INSERT INTO enrollments (student_id, class_id, formation, academic_year, enrollment_date, total_amount, discount, final_amount, status)
            VALUES (?, ?, ?, '2025-2026', ?, ?, ?, ?, 'enrolled')
        ");
        $stmtEnr->execute([$sid, $st[10], $st[11], $st[9], $tot, $disc, $fin]);
        $eid = $db->lastInsertId();

        // Seed 10-month payment schedule
        getPaymentSchedule($eid);

        // Seed Initial Payments if any paid
        if ($paid > 0) {
            $recNo = generateReceiptNumber();
            $stmtPay = $db->prepare("
                INSERT INTO payments (enrollment_id, student_id, receipt_no, amount, payment_date, month_covered, payment_mode, notes)
                VALUES (?, ?, ?, ?, ?, 'Septembre & Octobre 2025', 'cash', 'Acompte initial d inscription')
            ");
            $stmtPay->execute([$eid, $sid, $recNo, $paid, date('Y-m-d')]);

            syncPaymentSchedule($eid);
        }

        // Seed Attendance record
        $db->exec("INSERT INTO attendance_students (student_id, class_id, subject_id, date, status, notes) VALUES ($sid, {$st[10]}, 1, '" . date('Y-m-d') . "', 'present', 'Présent au cours')");
    }
}

echo "Démo data seeded successfully!\n";
