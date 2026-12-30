<?php
// attendance/students.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedClassId = $_GET['class_id'] ?? '';
$selectedStudentId = $_GET['student_id'] ?? '';
$selectedSubjectId = $_GET['subject_id'] ?? '';

// Handle Form Submission for Logging Attendance
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_attendance'])) {
    $attDate = $_POST['date'] ?? date('Y-m-d');
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $subjectId = !empty($_POST['subject_id']) ? (int)$_POST['subject_id'] : null;
    $statuses = $_POST['status'] ?? []; // student_id => status
    $notes = $_POST['notes'] ?? [];       // student_id => note

    try {
        $db->beginTransaction();

        $stmtDel = $db->prepare("DELETE FROM attendance_students WHERE date = :d AND class_id = :cid");
        $stmtDel->execute([':d' => $attDate, ':cid' => $classId]);

        $stmtIns = $db->prepare("
            INSERT INTO attendance_students (student_id, class_id, subject_id, date, status, notes)
            VALUES (:sid, :cid, :sjid, :d, :st, :n)
        ");

        foreach ($statuses as $sid => $st) {
            $stmtIns->execute([
                ':sid' => (int)$sid,
                ':cid' => $classId,
                ':sjid' => $subjectId,
                ':d' => $attDate,
                ':st' => $st,
                ':n' => $notes[$sid] ?? ''
            ]);
        }

        $db->commit();
        setFlash("Assiduité enregistrée avec succès pour la date du " . formatDate($attDate), 'success');
        redirect("/attendance/students.php?date=$attDate&class_id=$classId&subject_id=$subjectId");

    } catch (Exception $e) {
        $db->rollBack();
        $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
    }
}

// Fetch Classes & Subjects for Dropdowns
$classes = $db->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();
$subjects = $db->query("SELECT id, name FROM subjects ORDER BY name ASC")->fetchAll();

$selectedClassName = '';
foreach ($classes as $cl) {
    if ($cl['id'] == $selectedClassId) {
        $selectedClassName = $cl['name'];
        break;
    }
}

// Fetch Students in selected class if class chosen
$studentsToMark = [];
$existingAttendance = [];
if (!empty($selectedClassId)) {
    $stmtSt = $db->prepare("SELECT id, matricule, first_name, last_name FROM students WHERE class_id = :cid ORDER BY first_name ASC");
    $stmtSt->execute([':cid' => $selectedClassId]);
    $studentsToMark = $stmtSt->fetchAll();

    // Existing attendance records
    $stmtEx = $db->prepare("SELECT student_id, status, notes FROM attendance_students WHERE date = :d AND class_id = :cid");
    $stmtEx->execute([':d' => $selectedDate, ':cid' => $selectedClassId]);
    $existingAttendance = $stmtEx->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);
}

// Overall Attendance Statistics for current month
$currentMonthYear = date('Y-m');
$stmtStats = $db->prepare("
    SELECT status, COUNT(*) as count 
    FROM attendance_students 
    WHERE strftime('%Y-%m', date) = :my 
    GROUP BY status
");
$stmtStats->execute([':my' => $currentMonthYear]);
$rawStats = $stmtStats->fetchAll(PDO::FETCH_KEY_PAIR);

$stats = [
    'present' => $rawStats['present'] ?? 0,
    'absent' => $rawStats['absent'] ?? 0,
    'late' => $rawStats['late'] ?? 0,
    'justified' => $rawStats['justified'] ?? 0
];
$totalStats = array_sum($stats);

$pctPresent = $totalStats > 0 ? round(($stats['present'] / $totalStats) * 100) : 0;
$pctAbsent = $totalStats > 0 ? round(($stats['absent'] / $totalStats) * 100) : 0;
$pctLate = $totalStats > 0 ? round(($stats['late'] / $totalStats) * 100) : 0;
$pctJustified = $totalStats > 0 ? round(($stats['justified'] / $totalStats) * 100) : 0;

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle me-2"></i><?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header & Action Toolbar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 d-flex align-items-center gap-2">
                <span class="p-2 rounded-3 bg-warning-subtle text-warning d-inline-flex align-items-center justify-content-center" style="width:40px; height:40px;">
                    <i class="bi bi-calendar-check-fill fs-5"></i>
                </span>
                <?= __('student_attendance') ?>
            </h3>
            <p class="text-muted mb-0">Saisie et suivi de l'assiduité, présences et absences des élèves</p>
        </div>
        <div class="d-flex align-items-center gap-2 no-print">
            <a href="/attendance/students.php" class="btn btn-outline-secondary btn-sm shadow-sm" title="Réinitialiser la vue">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser
            </a>
            <?php if (!empty($selectedClassId) && !empty($studentsToMark)): ?>
                <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm shadow-sm">
                    <i class="bi bi-printer me-1"></i> Imprimer / PDF
                </button>
                <button type="button" onclick="exportStudentCSV()" class="btn btn-outline-success btn-sm shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Exporter
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Modern Stat Cards -->
    <div class="row g-3 mb-4">
        <!-- Present Days -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-success">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Jours Présent (Mois)</span>
                    <div class="stat-card-icon bg-success-light">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <h2 class="fw-bold text-dark mb-0"><?= number_format($stats['present']) ?></h2>
                    <span class="badge bg-success-subtle text-success rounded-pill small"><i class="bi bi-pie-chart-fill me-1"></i><?= $pctPresent ?>%</span>
                </div>
                <div class="progress progress-saas" style="height: 6px;">
                    <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pctPresent ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Absences Count -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-danger">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Nombre d'Absences (Mois)</span>
                    <div class="stat-card-icon bg-danger-light">
                        <i class="bi bi-x-circle-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <h2 class="fw-bold text-dark mb-0"><?= number_format($stats['absent']) ?></h2>
                    <span class="badge bg-danger-subtle text-danger rounded-pill small"><i class="bi bi-pie-chart-fill me-1"></i><?= $pctAbsent ?>%</span>
                </div>
                <div class="progress progress-saas" style="height: 6px;">
                    <div class="progress-bar bg-danger" role="progressbar" style="width: <?= $pctAbsent ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Late Count -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-warning">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Nombre de Retards (Mois)</span>
                    <div class="stat-card-icon bg-warning-light">
                        <i class="bi bi-clock-history"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <h2 class="fw-bold text-dark mb-0"><?= number_format($stats['late']) ?></h2>
                    <span class="badge bg-warning-subtle text-warning rounded-pill small"><i class="bi bi-pie-chart-fill me-1"></i><?= $pctLate ?>%</span>
                </div>
                <div class="progress progress-saas" style="height: 6px;">
                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pctLate ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Justified Absences -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-info">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold">Absences Justifiées (Mois)</span>
                    <div class="stat-card-icon bg-info-light">
                        <i class="bi bi-file-earmark-check-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <h2 class="fw-bold text-dark mb-0"><?= number_format($stats['justified']) ?></h2>
                    <span class="badge bg-info-subtle text-info rounded-pill small"><i class="bi bi-pie-chart-fill me-1"></i><?= $pctJustified ?>%</span>
                </div>
                <div class="progress progress-saas" style="height: 6px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: <?= $pctJustified ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card Zone -->
    <div class="card card-saas border-0 shadow-sm p-3 mb-4 no-print">
        <form method="GET" action="/attendance/students.php" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-calendar-event text-primary"></i> <?= __('date') ?>
                </label>
                <input type="date" name="date" class="form-control" value="<?= sanitize($selectedDate) ?>">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-semibold text-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-building text-primary"></i> <?= __('assigned_class') ?> *
                </label>
                <select name="class_id" class="form-select">
                    <option value=""><?= __('select_class') ?></option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($selectedClassId == $cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label small fw-semibold text-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-book text-primary"></i> Matière
                </label>
                <select name="subject_id" class="form-select">
                    <option value="">-- Toutes les matières --</option>
                    <?php foreach ($subjects as $sj): ?>
                        <option value="<?= $sj['id'] ?>" <?= ($selectedSubjectId == $sj['id']) ? 'selected' : '' ?>><?= sanitize($sj['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2 d-grid">
                <button type="submit" class="btn btn-primary shadow-sm">
                    <i class="bi bi-funnel-fill me-1"></i> Afficher
                </button>
            </div>
        </form>
    </div>

    <!-- Attendance Sheet & Student Table -->
    <?php if (!empty($selectedClassId)): ?>
        <div class="card card-saas border-0 shadow-sm p-4">
            <form method="POST" action="/attendance/students.php" id="attendanceForm">
                <input type="hidden" name="mark_attendance" value="1">
                <input type="hidden" name="date" value="<?= sanitize($selectedDate) ?>">
                <input type="hidden" name="class_id" value="<?= sanitize($selectedClassId) ?>">
                <input type="hidden" name="subject_id" value="<?= sanitize($selectedSubjectId) ?>">

                <!-- Sheet Top Header Controls -->
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4 pb-3 border-bottom">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold mb-0 text-dark">Fiche de Présence</h5>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3">
                                <?= sanitize($selectedClassName) ?>
                            </span>
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">
                                <?= formatDate($selectedDate) ?>
                            </span>
                        </div>
                        <small class="text-muted"><?= count($studentsToMark) ?> étudiant(s) inscrit(s) dans cette classe</small>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                        <!-- Search input -->
                        <div class="input-group input-group-sm" style="min-width: 220px;">
                            <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="studentSearch" class="form-control border-start-0" placeholder="Rechercher un étudiant..." onkeyup="filterStudentsTable()">
                        </div>

                        <!-- Bulk status quick actions -->
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-success" onclick="setAllStatuses('present')" title="Marquer tous présents">
                                <i class="bi bi-check-all me-1"></i> Tout Présent
                            </button>
                            <button type="button" class="btn btn-outline-danger" onclick="setAllStatuses('absent')" title="Marquer tous absents">
                                <i class="bi bi-x-lg me-1"></i> Tout Absent
                            </button>
                        </div>

                        <button type="submit" class="btn btn-success btn-sm shadow-sm px-3">
                            <i class="bi bi-check-circle me-1"></i> Enregistrer
                        </button>
                    </div>
                </div>

                <!-- Student Table -->
                <div class="table-responsive">
                    <table class="table table-saas align-middle" id="studentsTable">
                        <thead>
                            <tr>
                                <th><?= __('students') ?></th>
                                <th><?= __('matricule') ?></th>
                                <th>Classe</th>
                                <th style="min-width: 320px;">Statut d'assiduité</th>
                                <th>Motif / Remarque</th>
                                <th class="text-center no-print" style="width: 90px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($studentsToMark)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="bi bi-person-exclamation fs-1 text-secondary d-block mb-2"></i>
                                        Aucun étudiant inscrit dans cette classe.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($studentsToMark as $st): ?>
                                    <?php 
                                    $currStatus = $existingAttendance[$st['id']]['status'] ?? 'present'; 
                                    $currNote = $existingAttendance[$st['id']]['notes'] ?? ''; 
                                    $initials = strtoupper(mb_substr($st['first_name'], 0, 1) . mb_substr($st['last_name'], 0, 1));
                                    ?>
                                    <tr class="student-row" data-name="<?= strtolower(sanitize($st['first_name'] . ' ' . $st['last_name'] . ' ' . $st['matricule'])) ?>">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar-initials"><?= $initials ?></span>
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border font-monospace px-2 py-1">
                                                <?= sanitize($st['matricule']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                                <?= sanitize($selectedClassName) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group status-btn-group w-100" role="group">
                                                <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="pres_<?= $st['id'] ?>" value="present" <?= ($currStatus === 'present') ? 'checked' : '' ?> onchange="updateBadge(<?= $st['id'] ?>, 'present')">
                                                <label class="btn btn-outline-success" for="pres_<?= $st['id'] ?>">🟢 Présent</label>

                                                <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="abs_<?= $st['id'] ?>" value="absent" <?= ($currStatus === 'absent') ? 'checked' : '' ?> onchange="updateBadge(<?= $st['id'] ?>, 'absent')">
                                                <label class="btn btn-outline-danger" for="abs_<?= $st['id'] ?>">🔴 Absent</label>

                                                <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="lat_<?= $st['id'] ?>" value="late" <?= ($currStatus === 'late') ? 'checked' : '' ?> onchange="updateBadge(<?= $st['id'] ?>, 'late')">
                                                <label class="btn btn-outline-warning" for="lat_<?= $st['id'] ?>">🟠 Retard</label>

                                                <input type="radio" class="btn-check" name="status[<?= $st['id'] ?>]" id="jus_<?= $st['id'] ?>" value="justified" <?= ($currStatus === 'justified') ? 'checked' : '' ?> onchange="updateBadge(<?= $st['id'] ?>, 'justified')">
                                                <label class="btn btn-outline-info" for="jus_<?= $st['id'] ?>">🔵 Justifié</label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" id="note_<?= $st['id'] ?>" name="notes[<?= $st['id'] ?>]" class="form-control form-control-sm" placeholder="Motif si absent/justifié..." value="<?= sanitize($currNote) ?>">
                                        </td>
                                        <td class="text-center no-print">
                                            <div class="dropdown">
                                                <button type="button" class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown">
                                                    Action
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                    <li><a class="dropdown-item text-success" href="#" onclick="setStatusSingle(<?= $st['id'] ?>, 'present'); return false;"><i class="bi bi-check-circle me-2"></i>Présent</a></li>
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="setStatusSingle(<?= $st['id'] ?>, 'absent'); return false;"><i class="bi bi-x-circle me-2"></i>Absent</a></li>
                                                    <li><a class="dropdown-item text-warning" href="#" onclick="setStatusSingle(<?= $st['id'] ?>, 'late'); return false;"><i class="bi bi-clock me-2"></i>Retard</a></li>
                                                    <li><a class="dropdown-item text-info" href="#" onclick="setStatusSingle(<?= $st['id'] ?>, 'justified'); return false;"><i class="bi bi-file-check me-2"></i>Justifié</a></li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li><a class="dropdown-item text-secondary" href="#" onclick="clearNote(<?= $st['id'] ?>); return false;"><i class="bi bi-eraser me-2"></i>Effacer motif</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Form Footer Submit Button -->
                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top no-print">
                    <a href="/attendance/students.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Réinitialiser
                    </a>
                    <button type="submit" class="btn btn-success px-4 shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Enregistrer l'assiduité
                    </button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <!-- Modern Empty State -->
        <div class="empty-state-card shadow-sm">
            <div class="empty-state-icon-wrapper">
                <i class="bi bi-journal-bookmark-fill"></i>
            </div>
            <h4 class="fw-bold text-dark mb-2">Sélectionnez une classe</h4>
            <p class="text-muted mx-auto mb-4" style="max-width: 480px;">
                Veuillez choisir une classe et une date dans la zone de filtres ci-dessus pour afficher la liste des élèves et effectuer la saisie de l'assiduité.
            </p>
        </div>
    <?php endif; ?>
</main>

<script>
function filterStudentsTable() {
    const q = document.getElementById('studentSearch').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#studentsTable .student-row');
    rows.forEach(row => {
        const text = row.getAttribute('data-name') || '';
        if (text.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function setAllStatuses(statusVal) {
    const radioButtons = document.querySelectorAll(`#studentsTable input[type="radio"][value="${statusVal}"]`);
    radioButtons.forEach(radio => {
        radio.checked = true;
    });
}

function setStatusSingle(studentId, statusVal) {
    const radio = document.getElementById(`${statusVal.substr(0, 3)}_${studentId}`);
    if (radio) {
        radio.checked = true;
    }
}

function clearNote(studentId) {
    const noteInput = document.getElementById(`note_${studentId}`);
    if (noteInput) {
        noteInput.value = '';
    }
}

function exportStudentCSV() {
    const table = document.getElementById('studentsTable');
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        let rowData = [];
        cols.forEach((col, idx) => {
            // Exclude action column
            if (col.classList.contains('no-print')) return;
            
            let text = col.innerText.replace(/(\r\n|\n|\r)/gm, ' ').trim();
            // Handle select inputs or radio choices inside status column
            if (idx === 3) {
                const checkedRadio = col.querySelector('input[type="radio"]:checked');
                if (checkedRadio) {
                    text = checkedRadio.value.toUpperCase();
                }
            }
            if (idx === 4) {
                const noteInput = col.querySelector('input[type="text"]');
                if (noteInput) {
                    text = noteInput.value;
                }
            }
            rowData.push('"' + text.replace(/"/g, '""') + '"');
        });
        if (rowData.length > 0) csv.push(rowData.join(','));
    });

    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement('a');
    downloadLink.download = 'Fiche_Assiduite_Etudiants_' + new Date().toISOString().slice(0, 10) + '.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
