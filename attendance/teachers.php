<?php
// attendance/teachers.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$selectedDate = $_GET['date'] ?? date('Y-m-d');

// Save Teacher Attendance Form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_teacher_attendance'])) {
    $attDate = $_POST['date'] ?? date('Y-m-d');
    $statuses = $_POST['status'] ?? [];
    $justifications = $_POST['justification'] ?? [];

    try {
        $db->beginTransaction();

        $db->prepare("DELETE FROM attendance_teachers WHERE date = :d")->execute([':d' => $attDate]);

        $stmtIns = $db->prepare("
            INSERT INTO attendance_teachers (teacher_id, date, status, justification)
            VALUES (:tid, :d, :st, :jus)
        ");

        foreach ($statuses as $tid => $st) {
            $stmtIns->execute([
                ':tid' => (int)$tid,
                ':d' => $attDate,
                ':st' => $st,
                ':jus' => $justifications[$tid] ?? ''
            ]);
        }

        $db->commit();
        setFlash("Présences des professeurs enregistrées avec succès.", 'success');
        redirect("/attendance/teachers.php?date=$attDate");

    } catch (Exception $e) {
        $db->rollBack();
        setFlash("Erreur : " . $e->getMessage(), 'danger');
    }
}

// Fetch all active teachers
$teachers = $db->query("SELECT id, first_name, last_name, specialty FROM teachers WHERE status = 'active' ORDER BY first_name ASC")->fetchAll();

// Existing attendance
$stmtEx = $db->prepare("SELECT teacher_id, status, justification FROM attendance_teachers WHERE date = :d");
$stmtEx->execute([':d' => $selectedDate]);
$existingAttendance = $stmtEx->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);

// Monthly Statistics
$currentMonthYear = date('Y-m');
$stmtStats = $db->prepare("
    SELECT status, COUNT(*) as count 
    FROM attendance_teachers 
    WHERE strftime('%Y-%m', date) = :my 
    GROUP BY status
");
$stmtStats->execute([':my' => $currentMonthYear]);
$rawStats = $stmtStats->fetchAll(PDO::FETCH_KEY_PAIR);

$stats = [
    'present' => $rawStats['present'] ?? 0,
    'absent' => $rawStats['absent'] ?? 0,
    'late' => $rawStats['late'] ?? 0,
    'leave' => $rawStats['leave'] ?? 0
];
$totalStats = array_sum($stats);

$pctPresent = $totalStats > 0 ? round(($stats['present'] / $totalStats) * 100) : 0;
$pctAbsent = $totalStats > 0 ? round(($stats['absent'] / $totalStats) * 100) : 0;
$pctLate = $totalStats > 0 ? round(($stats['late'] / $totalStats) * 100) : 0;
$pctLeave = $totalStats > 0 ? round(($stats['leave'] / $totalStats) * 100) : 0;

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle me-2"></i><?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header & Action Toolbar -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 d-flex align-items-center gap-2">
                <span class="p-2 rounded-3 bg-purple-subtle text-purple d-inline-flex align-items-center justify-content-center" style="width:40px; height:40px; background-color: #f3e8ff; color: #7e22ce;">
                    <i class="bi bi-calendar-x-fill fs-5"></i>
                </span>
                <?= __('teacher_attendance') ?>
            </h3>
            <p class="text-muted mb-0">Suivi quotidien de la présence et des absences des professeurs</p>
        </div>
        <div class="d-flex align-items-center gap-2 no-print">
            <a href="/attendance/teachers.php" class="btn btn-outline-secondary btn-sm shadow-sm" title="Réinitialiser la vue">
                <i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser
            </a>
            <?php if (!empty($teachers)): ?>
                <button type="button" onclick="window.print()" class="btn btn-outline-dark btn-sm shadow-sm">
                    <i class="bi bi-printer me-1"></i> Imprimer / PDF
                </button>
                <button type="button" onclick="exportTeacherCSV()" class="btn btn-outline-success btn-sm shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Exporter
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Monthly Statistics Cards (Green, Red, Orange, Blue) -->
    <div class="row g-3 mb-4">
        <!-- Present -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-success">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold"><?= __('present') ?></span>
                    <div class="stat-card-icon bg-success-light">
                        <i class="bi bi-person-check-fill"></i>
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

        <!-- Absent -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-danger">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold"><?= __('absent') ?></span>
                    <div class="stat-card-icon bg-danger-light">
                        <i class="bi bi-person-x-fill"></i>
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

        <!-- Late -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-warning">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold"><?= __('late') ?></span>
                    <div class="stat-card-icon bg-warning-light">
                        <i class="bi bi-alarm-fill"></i>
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

        <!-- Leave / Congé -->
        <div class="col-12 col-sm-6 col-lg-3">
            <div class="stat-card-modern stat-border-info">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-muted small fw-semibold"><?= __('leave') ?></span>
                    <div class="stat-card-icon bg-info-light">
                        <i class="bi bi-briefcase-fill"></i>
                    </div>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-2">
                    <h2 class="fw-bold text-dark mb-0"><?= number_format($stats['leave']) ?></h2>
                    <span class="badge bg-info-subtle text-info rounded-pill small"><i class="bi bi-pie-chart-fill me-1"></i><?= $pctLeave ?>%</span>
                </div>
                <div class="progress progress-saas" style="height: 6px;">
                    <div class="progress-bar bg-info" role="progressbar" style="width: <?= $pctLeave ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Date selector & Quick Toolbar -->
    <div class="card card-saas border-0 shadow-sm p-3 mb-4 no-print">
        <form method="GET" action="/attendance/teachers.php" class="row g-3 align-items-end">
            <div class="col-12 col-md-5 col-lg-4">
                <label class="form-label small fw-semibold text-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-calendar-event text-primary"></i> <?= __('date') ?>
                </label>
                <div class="input-group">
                    <input type="date" name="date" class="form-control" value="<?= sanitize($selectedDate) ?>">
                    <button type="submit" class="btn btn-primary shadow-sm">
                        <i class="bi bi-arrow-clockwise me-1"></i> Actualiser
                    </button>
                </div>
            </div>

            <div class="col-12 col-md-7 col-lg-8">
                <label class="form-label small fw-semibold text-secondary d-flex align-items-center gap-1">
                    <i class="bi bi-search text-primary"></i> Recherche rapide
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="teacherSearch" class="form-control border-start-0" placeholder="Rechercher un professeur (Nom, discipline)..." onkeyup="filterTeachersTable()">
                </div>
            </div>
        </form>
    </div>

    <!-- Teacher Table Card -->
    <div class="card card-saas border-0 shadow-sm p-4">
        <form method="POST" action="/attendance/teachers.php" id="teacherAttendanceForm">
            <input type="hidden" name="mark_teacher_attendance" value="1">
            <input type="hidden" name="date" value="<?= sanitize($selectedDate) ?>">

            <!-- Table Top Bar Controls -->
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1 text-dark">Suivi Professeurs</h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3">
                            Date: <?= formatDate($selectedDate) ?>
                        </span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3">
                            <?= count($teachers) ?> professeur(s) actif(s)
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2 no-print">
                    <button type="button" class="btn btn-outline-success btn-sm" onclick="setAllTeacherStatuses('present')" title="Marquer tous présents">
                        <i class="bi bi-check-all me-1"></i> Tous Présents
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm" onclick="setAllTeacherStatuses('absent')" title="Marquer tous absents">
                        <i class="bi bi-x-lg me-1"></i> Tous Absents
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 shadow-sm">
                        <i class="bi bi-check-circle me-1"></i> Enregistrer
                    </button>
                </div>
            </div>

            <!-- Table View -->
            <div class="table-responsive">
                <table class="table table-saas align-middle" id="teachersTable">
                    <thead>
                        <tr>
                            <th>Professeur</th>
                            <th>Spécialité / Discipline</th>
                            <th style="min-width: 320px;">Statut</th>
                            <th>Motif / Justification</th>
                            <th class="text-center no-print" style="width: 90px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($teachers)): ?>
                            <tr id="emptyRow">
                                <td colspan="5" class="text-center text-muted py-5">
                                    <div class="empty-state-icon-wrapper mb-3" style="width:60px; height:60px; font-size:1.8rem;">
                                        <i class="bi bi-person-x"></i>
                                    </div>
                                    <h5 class="fw-semibold text-dark">Aucun professeur enregistré</h5>
                                    <p class="small text-muted mb-0">Il n'y a aucun professeur actif configuré dans la base de données.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($teachers as $t): ?>
                                <?php 
                                $currStatus = $existingAttendance[$t['id']]['status'] ?? 'present';
                                $currJus = $existingAttendance[$t['id']]['justification'] ?? '';
                                $initials = strtoupper(mb_substr($t['first_name'], 0, 1) . mb_substr($t['last_name'], 0, 1));
                                ?>
                                <tr class="teacher-row" data-name="<?= strtolower(sanitize($t['first_name'] . ' ' . $t['last_name'] . ' ' . ($t['specialty'] ?? ''))) ?>">
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar-initials" style="background: linear-gradient(135deg, #8b5cf6, #6d28d9);"><?= $initials ?></span>
                                            <div>
                                                <div class="fw-semibold text-dark"><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border px-2 py-1">
                                            <i class="bi bi-book me-1 text-primary"></i><?= sanitize($t['specialty'] ?? 'Général') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="btn-group status-btn-group w-100" role="group">
                                            <input type="radio" class="btn-check" name="status[<?= $t['id'] ?>]" id="tpres_<?= $t['id'] ?>" value="present" <?= ($currStatus === 'present') ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-success" for="tpres_<?= $t['id'] ?>">🟢 Présent</label>

                                            <input type="radio" class="btn-check" name="status[<?= $t['id'] ?>]" id="tabs_<?= $t['id'] ?>" value="absent" <?= ($currStatus === 'absent') ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-danger" for="tabs_<?= $t['id'] ?>">🔴 Absent</label>

                                            <input type="radio" class="btn-check" name="status[<?= $t['id'] ?>]" id="tlat_<?= $t['id'] ?>" value="late" <?= ($currStatus === 'late') ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-warning" for="tlat_<?= $t['id'] ?>">🟠 Retard</label>

                                            <input type="radio" class="btn-check" name="status[<?= $t['id'] ?>]" id="tlea_<?= $t['id'] ?>" value="leave" <?= ($currStatus === 'leave') ? 'checked' : '' ?>>
                                            <label class="btn btn-outline-info" for="tlea_<?= $t['id'] ?>">🔵 Congé</label>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" id="tjus_<?= $t['id'] ?>" name="justification[<?= $t['id'] ?>]" class="form-control form-control-sm" placeholder="Motif si absent/retard/congé..." value="<?= sanitize($currJus) ?>">
                                    </td>
                                    <td class="text-center no-print">
                                        <div class="dropdown">
                                            <button type="button" class="btn btn-sm btn-light border dropdown-toggle" data-bs-toggle="dropdown">
                                                Action
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                                <li><a class="dropdown-item text-success" href="#" onclick="setTeacherStatusSingle(<?= $t['id'] ?>, 'present'); return false;"><i class="bi bi-check-circle me-2"></i>Présent</a></li>
                                                <li><a class="dropdown-item text-danger" href="#" onclick="setTeacherStatusSingle(<?= $t['id'] ?>, 'absent'); return false;"><i class="bi bi-x-circle me-2"></i>Absent</a></li>
                                                <li><a class="dropdown-item text-warning" href="#" onclick="setTeacherStatusSingle(<?= $t['id'] ?>, 'late'); return false;"><i class="bi bi-clock me-2"></i>Retard</a></li>
                                                <li><a class="dropdown-item text-info" href="#" onclick="setTeacherStatusSingle(<?= $t['id'] ?>, 'leave'); return false;"><i class="bi bi-briefcase me-2"></i>Congé</a></li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li><a class="dropdown-item text-secondary" href="#" onclick="clearTeacherJustification(<?= $t['id'] ?>); return false;"><i class="bi bi-eraser me-2"></i>Effacer motif</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Form Bottom Footer -->
            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top no-print">
                <a href="/attendance/teachers.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Réinitialiser
                </a>
                <button type="submit" class="btn btn-primary px-4 shadow-sm">
                    <i class="bi bi-check-circle-fill me-1"></i> Enregistrer
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function filterTeachersTable() {
    const q = document.getElementById('teacherSearch').value.toLowerCase().trim();
    const rows = document.querySelectorAll('#teachersTable .teacher-row');
    rows.forEach(row => {
        const text = row.getAttribute('data-name') || '';
        if (text.includes(q)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

function setAllTeacherStatuses(statusVal) {
    const prefixMap = {
        'present': 'tpres',
        'absent': 'tabs',
        'late': 'tlat',
        'leave': 'tlea'
    };
    const radioButtons = document.querySelectorAll(`#teachersTable input[type="radio"][value="${statusVal}"]`);
    radioButtons.forEach(radio => {
        radio.checked = true;
    });
}

function setTeacherStatusSingle(teacherId, statusVal) {
    const prefixMap = {
        'present': 'tpres',
        'absent': 'tabs',
        'late': 'tlat',
        'leave': 'tlea'
    };
    const prefix = prefixMap[statusVal] || 'tpres';
    const radio = document.getElementById(`${prefix}_${teacherId}`);
    if (radio) {
        radio.checked = true;
    }
}

function clearTeacherJustification(teacherId) {
    const input = document.getElementById(`tjus_${teacherId}`);
    if (input) {
        input.value = '';
    }
}

function exportTeacherCSV() {
    const table = document.getElementById('teachersTable');
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('th, td');
        let rowData = [];
        cols.forEach((col, idx) => {
            if (col.classList.contains('no-print')) return;
            
            let text = col.innerText.replace(/(\r\n|\n|\r)/gm, ' ').trim();
            if (idx === 2) {
                const checkedRadio = col.querySelector('input[type="radio"]:checked');
                if (checkedRadio) {
                    text = checkedRadio.value.toUpperCase();
                }
            }
            if (idx === 3) {
                const jusInput = col.querySelector('input[type="text"]');
                if (jusInput) {
                    text = jusInput.value;
                }
            }
            rowData.push('"' + text.replace(/"/g, '""') + '"');
        });
        if (rowData.length > 0) csv.push(rowData.join(','));
    });

    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const downloadLink = document.createElement('a');
    downloadLink.download = 'Fiche_Assiduite_Professeurs_' + new Date().toISOString().slice(0, 10) + '.csv';
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
