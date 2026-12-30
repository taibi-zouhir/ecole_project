<?php
// database/init.php

function initDatabase() {
    $db = getDB();

    $queries = [
        "CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password TEXT NOT NULL,
            name TEXT NOT NULL,
            email TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS levels (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            school_name TEXT NOT NULL,
            school_address TEXT,
            school_phone TEXT,
            school_email TEXT,
            school_logo TEXT,
            academic_year TEXT DEFAULT '2025-2026',
            currency TEXT DEFAULT 'DH',
            default_lang TEXT DEFAULT 'fr'
        );",

        "CREATE TABLE IF NOT EXISTS teachers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            cin TEXT,
            phone TEXT,
            email TEXT,
            address TEXT,
            specialty TEXT,
            hire_date DATE,
            salary REAL DEFAULT 0,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS classes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            level TEXT,
            level_id INTEGER,
            formation TEXT,
            academic_year TEXT DEFAULT '2025-2026',
            room TEXT,
            teacher_id INTEGER,
            max_students INTEGER DEFAULT 30,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
            FOREIGN KEY (level_id) REFERENCES levels(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS subjects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            description TEXT,
            teacher_id INTEGER,
            hours INTEGER DEFAULT 0,
            class_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS modules (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            code TEXT NOT NULL UNIQUE,
            description TEXT,
            semester TEXT,
            hours INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS module_subjects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module_id INTEGER NOT NULL,
            subject_id INTEGER NOT NULL,
            FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            UNIQUE(module_id, subject_id)
        );",

        "CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            matricule TEXT NOT NULL UNIQUE,
            first_name TEXT NOT NULL,
            last_name TEXT NOT NULL,
            cin TEXT,
            dob DATE,
            gender TEXT,
            phone TEXT,
            email TEXT,
            address TEXT,
            registration_date DATE,
            class_id INTEGER,
            level_id INTEGER,
            formation TEXT,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
            FOREIGN KEY (level_id) REFERENCES levels(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS enrollments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            class_id INTEGER,
            formation TEXT,
            academic_year TEXT DEFAULT '2025-2026',
            enrollment_date DATE,
            total_amount REAL DEFAULT 0,
            discount REAL DEFAULT 0,
            final_amount REAL DEFAULT 0,
            status TEXT DEFAULT 'enrolled',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            enrollment_id INTEGER NOT NULL,
            student_id INTEGER NOT NULL,
            receipt_no TEXT NOT NULL UNIQUE,
            amount REAL NOT NULL,
            payment_date DATE NOT NULL,
            month_covered TEXT,
            payment_mode TEXT DEFAULT 'cash',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS payment_schedules (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            enrollment_id INTEGER NOT NULL,
            student_id INTEGER NOT NULL,
            month_name TEXT NOT NULL,
            due_date DATE,
            expected_amount REAL DEFAULT 0,
            paid_amount REAL DEFAULT 0,
            status TEXT DEFAULT 'unpaid',
            FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS attendance_students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            class_id INTEGER,
            subject_id INTEGER,
            teacher_id INTEGER,
            date DATE NOT NULL,
            status TEXT NOT NULL,
            notes TEXT,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS attendance_teachers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            teacher_id INTEGER NOT NULL,
            date DATE NOT NULL,
            hours REAL DEFAULT 0,
            status TEXT NOT NULL,
            justification TEXT,
            remarks TEXT,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS registration_fees (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            academic_year TEXT NOT NULL DEFAULT '2025-2026',
            fee_amount REAL DEFAULT 0,
            discount REAL DEFAULT 0,
            final_amount REAL DEFAULT 0,
            paid_amount REAL DEFAULT 0,
            payment_date DATE,
            receipt_no TEXT,
            payment_mode TEXT DEFAULT 'cash',
            status TEXT DEFAULT 'unpaid',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS transport_lines (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            description TEXT,
            departure_point TEXT,
            stops TEXT,
            monthly_fee REAL DEFAULT 0,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS student_transport (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            transport_line_id INTEGER,
            departure_point TEXT,
            stop_point TEXT,
            monthly_fee REAL DEFAULT 0,
            start_date DATE,
            end_date DATE,
            uses_transport INTEGER DEFAULT 1,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (transport_line_id) REFERENCES transport_lines(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS transport_payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            student_transport_id INTEGER,
            month_name TEXT NOT NULL,
            month_year TEXT NOT NULL,
            expected_amount REAL DEFAULT 0,
            paid_amount REAL DEFAULT 0,
            payment_date DATE,
            receipt_no TEXT,
            payment_mode TEXT DEFAULT 'cash',
            status TEXT DEFAULT 'unpaid',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            FOREIGN KEY (student_transport_id) REFERENCES student_transport(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS rooms (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            number TEXT,
            capacity INTEGER DEFAULT 30,
            type TEXT DEFAULT 'classroom',
            equipment TEXT,
            status TEXT DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS school_years (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL UNIQUE,
            start_date DATE,
            end_date DATE,
            is_current INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );",

        "CREATE TABLE IF NOT EXISTS schedules (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            day_of_week TEXT NOT NULL,
            start_time TEXT NOT NULL,
            end_time TEXT NOT NULL,
            teacher_id INTEGER,
            class_id INTEGER,
            subject_id INTEGER,
            module_id INTEGER,
            room_id INTEGER,
            school_year_id INTEGER,
            academic_year TEXT DEFAULT '2025-2026',
            semester TEXT DEFAULT 'S1',
            session_type TEXT DEFAULT 'cours',
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE SET NULL,
            FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
            FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL,
            FOREIGN KEY (school_year_id) REFERENCES school_years(id) ON DELETE SET NULL
        );",

        "CREATE TABLE IF NOT EXISTS insurance_payments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_id INTEGER NOT NULL,
            academic_year TEXT DEFAULT '2025-2026',
            insurance_amount REAL DEFAULT 0,
            paid_amount REAL DEFAULT 0,
            payment_date DATE,
            status TEXT DEFAULT 'unpaid',
            payment_mode TEXT DEFAULT 'cash',
            receipt_no TEXT,
            notes TEXT,
            is_valid INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        );",

        // ─── Reçus unifiés (regroupant formation + inscription + transport) ────
        "CREATE TABLE IF NOT EXISTS unified_receipts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            receipt_no TEXT NOT NULL UNIQUE,
            student_id INTEGER NOT NULL,
            payment_date DATE NOT NULL,
            payment_mode TEXT DEFAULT 'cash',
            notes TEXT,
            total_formation REAL DEFAULT 0,
            total_inscription REAL DEFAULT 0,
            total_transport REAL DEFAULT 0,
            grand_total REAL DEFAULT 0,
            grand_remaining REAL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        );",

        "CREATE TABLE IF NOT EXISTS unified_receipt_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            receipt_id INTEGER NOT NULL,
            item_type TEXT NOT NULL,
            reference_id INTEGER,
            month_label TEXT,
            amount_due REAL DEFAULT 0,
            amount_paid REAL DEFAULT 0,
            amount_remaining REAL DEFAULT 0,
            status TEXT DEFAULT 'unpaid',
            FOREIGN KEY (receipt_id) REFERENCES unified_receipts(id) ON DELETE CASCADE
        );",

        // ─── Traçabilité des opérations par utilisateur ───────────────────────
        "CREATE TABLE IF NOT EXISTS activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            admin_id INTEGER,
            admin_username TEXT NOT NULL,
            admin_name TEXT NOT NULL,
            admin_role TEXT DEFAULT 'superadmin',
            action TEXT NOT NULL,
            module TEXT NOT NULL,
            description TEXT,
            ip_address TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
        );"
    ];

    foreach ($queries as $sql) {
        $db->exec($sql);
    }

    // ─── Ajouter colonne 'role' à admins si elle n'existe pas déjà ──────────
    try {
        $db->exec("ALTER TABLE admins ADD COLUMN role TEXT DEFAULT 'superadmin'");
    } catch (Exception $e) {
        // La colonne existe déjà — on ignore l'erreur
    }

    // ─── Seed default admin (superadmin) si absent ───────────────────────────
    $stmtAdmin = $db->query("SELECT COUNT(*) FROM admins WHERE username = 'admin'");
    if ($stmtAdmin->fetchColumn() == 0) {
        $hashedPass = password_hash('admin123', PASSWORD_BCRYPT);
        $stmtInsert = $db->prepare("INSERT INTO admins (username, password, name, email, role) VALUES (:u, :p, :n, :e, :r)");
        $stmtInsert->execute([
            ':u' => 'admin',
            ':p' => $hashedPass,
            ':n' => 'Administrateur Général',
            ':e' => 'admin@ecole.ma',
            ':r' => 'superadmin'
        ]);
    }

    // ─── S'assurer que le compte admin existant a bien le rôle superadmin ───
    $db->exec("UPDATE admins SET role = 'superadmin' WHERE username = 'admin' AND (role IS NULL OR role = '')");

    // ─── Seed compte administratif (secretaire) si absent ───────────────────
    $stmtSec = $db->query("SELECT COUNT(*) FROM admins WHERE username = 'secretaire'");
    if ($stmtSec->fetchColumn() == 0) {
        $hashedPassSec = password_hash('1234', PASSWORD_BCRYPT);
        $stmtInsertSec = $db->prepare("INSERT INTO admins (username, password, name, email, role) VALUES (:u, :p, :n, :e, :r)");
        $stmtInsertSec->execute([
            ':u' => 'secretaire',
            ':p' => $hashedPassSec,
            ':n' => 'Secrétariat',
            ':e' => 'secretaire@ecole.ma',
            ':r' => 'administratif'
        ]);
    }

    // ─── Seed default settings si absent ────────────────────────────────────
    $stmtSettings = $db->query("SELECT COUNT(*) FROM settings");
    if ($stmtSettings->fetchColumn() == 0) {
        $stmtInsertSet = $db->prepare("INSERT INTO settings (school_name, school_address, school_phone, school_email, academic_year, currency, default_lang) VALUES (:name, :addr, :phone, :email, :year, :curr, :lang)");
        $stmtInsertSet->execute([
            ':name'  => 'École Internationale Excel',
            ':addr'  => '100 Boulevard Zerktouni, Casablanca',
            ':phone' => '+212 522 34 56 78',
            ':email' => 'contact@excel-ecole.ma',
            ':year'  => '2025-2026',
            ':curr'  => 'DH',
            ':lang'  => 'fr'
        ]);
    }

    // ─── Seed default school year si absent ─────────────────────────────────
    $stmtSY = $db->query("SELECT COUNT(*) FROM school_years");
    if ($stmtSY->fetchColumn() == 0) {
        $db->exec("INSERT INTO school_years (name, start_date, end_date, is_current) VALUES ('2025-2026', '2025-09-01', '2026-06-30', 1)");
    }
}
