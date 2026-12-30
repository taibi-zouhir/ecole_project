<?php
// transport/payments/index.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();

$searchFilter = trim($_GET['q'] ?? '');
$monthFilter  = trim($_GET['month'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$viewMode     = trim($_GET['view'] ?? 'matrix'); // 'matrix' or 'summary'

// School year months list in chronological order
$schoolMonths = [
    'Septembre', 'Octobre', 'Novembre', 'Décembre', 
    'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin'
];

// Fetch all active transport students
$stmtStudents = $db->query("
    SELECT s.id as student_id, s.first_name, s.last_name, s.matricule, c.name as class_name, l.name as line_name, st.monthly_fee
    FROM student_transport st
    JOIN students s ON st.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN transport_lines l ON st.transport_line_id = l.id
    WHERE st.status = 'active' AND st.uses_transport = 1
    ORDER BY s.first_name, s.last_name
");
$allTransportStudents = $stmtStudents->fetchAll();

$studentSchedules = [];
$totalGlobalExpected = 0;
$totalGlobalPaid = 0;

foreach ($allTransportStudents as $st) {
    $sid = (int)$st['student_id'];
    // getTransportSchedule automatically syncs & returns the 10 months
    $schedules = getTransportSchedule($sid);
    
    $byMonth = [];
    $sumExp = 0;
    $sumPaid = 0;
    
    foreach ($schedules as $sc) {
        $byMonth[$sc['month_name']] = $sc;
        $sumExp += (float)$sc['expected_amount'];
        $sumPaid += (float)$sc['paid_amount'];
    }
    
    $st['schedules'] = $byMonth;
    $st['total_expected'] = $sumExp;
    $st['total_paid'] = $sumPaid;
    $st['total_remaining'] = max(0, $sumExp - $sumPaid);
    
    // Apply filters
    $keep = true;
    
    if ($searchFilter !== '') {
        $fullName = mb_strtolower($st['first_name'] . ' ' . $st['last_name'] . ' ' . $st['matricule']);
        if (mb_strpos($fullName, mb_strtolower($searchFilter)) === false) {
            $keep = false;
        }
    }
    
    if ($keep && $monthFilter !== '') {
        if (isset($byMonth[$monthFilter])) {
            $mSc = $byMonth[$monthFilter];
            if ($statusFilter === 'paid' && $mSc['status'] !== 'paid') $keep = false;
            if ($statusFilter === 'unpaid' && $mSc['status'] !== 'unpaid') $keep = false;
            if ($statusFilter === 'partial' && $mSc['status'] !== 'partial') $keep = false;
        } else {
            $keep = false;
        }
    } elseif ($keep && $statusFilter !== '') {
        if ($statusFilter === 'paid' && $st['total_remaining'] > 0) $keep = false;
        if ($statusFilter === 'unpaid' && $st['total_paid'] > 0) $keep = false;
        if ($statusFilter === 'partial' && ($st['total_paid'] <= 0 || $st['total_remaining'] <= 0)) $keep = false;
    }
    
    if ($keep) {
        $studentSchedules[] = $st;
        $totalGlobalExpected += $sumExp;
        $totalGlobalPaid += $sumPaid;
    }
}

$totalGlobalRemaining = max(0, $totalGlobalExpected - $totalGlobalPaid);
$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-cash-stack text-warning me-2"></i>Paiements Transport (Année Scolaire)</h3>
            <p class="text-muted mb-0">Suivi et gestion mensuelle des règlements de transport pour chaque mois de l'année scolaire.</p>
        </div>
        <a href="/transport/students/assign.php" class="btn btn-primary shadow-sm"><i class="bi bi-person-plus me-1"></i> Affecter Élève au Transport</a>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/index.php">
                <i class="bi bi-speedometer2 me-1"></i> Vue Générale
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/lines/index.php">
                <i class="bi bi-geo-alt me-1"></i> Lignes de Transport
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/students/index.php">
                <i class="bi bi-people me-1"></i> Élèves Inscrits
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/transport/payments/index.php">
                <i class="bi bi-cash-stack me-1"></i> Paiements Mensuels
            </a>
        </li>
    </ul>

    <!-- Global Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Dû (Sélection)</small>
                        <span class="fw-bold fs-5 text-dark"><?= formatMoney($totalGlobalExpected) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                        <i class="bi bi-check-circle-fill fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Recouvré</small>
                        <span class="fw-bold fs-5 text-success"><?= formatMoney($totalGlobalPaid) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-3">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Reste à Recouvrer</small>
                        <span class="fw-bold fs-5 text-danger"><?= formatMoney($totalGlobalRemaining) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & View Switcher -->
    <div class="card card-saas p-3 mb-4 shadow-sm">
        <form method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="view" value="<?= sanitize($viewMode) ?>">
            
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" class="form-control border-start-0" placeholder="Rechercher élève, matricule..." value="<?= sanitize($searchFilter) ?>">
                </div>
            </div>
            
            <div class="col-md-3">
                <select name="month" class="form-select">
                    <option value="">-- Tous les mois scolaires --</option>
                    <?php foreach ($schoolMonths as $sm): ?>
                        <option value="<?= $sm ?>" <?= $monthFilter === $sm ? 'selected' : '' ?>><?= $sm ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Tous les statuts --</option>
                    <option value="paid" <?= $statusFilter === 'paid' ? 'selected' : '' ?>>Payé / Soldé</option>
                    <option value="partial" <?= $statusFilter === 'partial' ? 'selected' : '' ?>>Paiement Partiel</option>
                    <option value="unpaid" <?= $statusFilter === 'unpaid' ? 'selected' : '' ?>>Non Payé</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-filter me-1"></i> Filtrer</button>
                <a href="/transport/payments/index.php" class="btn btn-outline-secondary" title="Réinitialiser"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- View Mode Selector -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="btn-group shadow-sm" role="group">
            <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'matrix'])) ?>" class="btn btn-sm <?= $viewMode === 'matrix' ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="bi bi-grid-3x3-gap-fill me-1"></i> Grille Mensuelle (10 Mois)
            </a>
            <a href="?<?= http_build_query(array_merge($_GET, ['view' => 'summary'])) ?>" class="btn btn-sm <?= $viewMode === 'summary' ? 'btn-primary' : 'btn-outline-primary' ?>">
                <i class="bi bi-table me-1"></i> Vue Synthétique
            </a>
        </div>
        <small class="text-muted">Élèves trouvés : <strong><?= count($studentSchedules) ?></strong></small>
    </div>

    <!-- Content Card -->
    <div class="card card-saas p-4 shadow-sm">
        <?php if ($viewMode === 'matrix'): ?>
            <!-- Matrice Mensuelle 10 Mois -->
            <div class="table-responsive">
                <table class="table table-bordered table-saas align-middle text-center mb-0">
                    <thead class="table-light align-middle">
                        <tr>
                            <th class="text-start" style="min-width: 220px;">Élève / Ligne</th>
                            <?php foreach ($schoolMonths as $sm): ?>
                                <th style="min-width: 85px;" class="small fw-bold <?= ($monthFilter === $sm) ? 'bg-primary text-white' : '' ?>">
                                    <?= mb_substr($sm, 0, 4) ?>.
                                </th>
                            <?php endforeach; ?>
                            <th style="min-width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($studentSchedules)): ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted py-4">Aucun élève trouvé pour ces critères.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentSchedules as $st): ?>
                                <tr>
                                    <td class="text-start">
                                        <div class="fw-bold text-dark">
                                            <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="text-dark text-decoration-none">
                                                <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?>
                                            </a>
                                        </div>
                                        <small class="text-muted d-block"><code><?= sanitize($st['matricule']) ?></code> • <?= sanitize($st['line_name'] ?? 'Aucune ligne') ?></small>
                                    </td>
                                    <?php foreach ($schoolMonths as $sm): ?>
                                        <?php 
                                            $mSc = $st['schedules'][$sm] ?? null;
                                            $status = $mSc['status'] ?? 'unpaid';
                                            $paid = (float)($mSc['paid_amount'] ?? 0);
                                            $exp = (float)($mSc['expected_amount'] ?? 0);
                                        ?>
                                        <td class="p-1 align-middle">
                                            <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="text-decoration-none">
                                                <?php if ($status === 'paid'): ?>
                                                    <span class="badge bg-success w-100 py-2 d-block" title="Payé (<?= formatMoney($paid) ?>)">
                                                        <i class="bi bi-check-lg"></i>
                                                    </span>
                                                <?php elseif ($status === 'partial'): ?>
                                                    <span class="badge bg-warning text-dark w-100 py-2 d-block" title="Partiel: <?= formatMoney($paid) ?> / <?= formatMoney($exp) ?>">
                                                        <?= round($paid) ?> DH
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle w-100 py-2 d-block" title="Non Payé (Dû: <?= formatMoney($exp) ?>)">
                                                        -
                                                    </span>
                                                <?php endif; ?>
                                            </a>
                                        </td>
                                    <?php endforeach; ?>
                                    <td>
                                        <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-cash me-1"></i>Régler
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Légende -->
            <div class="d-flex gap-3 mt-3 pt-3 border-top small text-muted">
                <span><strong>Légende :</strong></span>
                <span><span class="badge bg-success px-2 py-1"><i class="bi bi-check-lg me-1"></i>Payé</span> Mois soldé</span>
                <span><span class="badge bg-warning text-dark px-2 py-1">Partiel</span> Acompte versé</span>
                <span><span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle px-2 py-1">-</span> Non payé</span>
            </div>

        <?php else: ?>
            <!-- Vue Synthétique -->
            <div class="table-responsive">
                <table class="table table-saas align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Élève</th>
                            <th>Ligne</th>
                            <th>Total Prévu (Année)</th>
                            <th>Total Payé</th>
                            <th>Reste à Payer</th>
                            <th>Statut Global</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($studentSchedules)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Aucun élève trouvé.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($studentSchedules as $st): 
                                $reste = $st['total_remaining'];
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                                <?= mb_substr($st['first_name'], 0, 1) ?><?= mb_substr($st['last_name'], 0, 1) ?>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 fw-bold">
                                                    <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="text-dark text-decoration-none">
                                                        <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted"><?= sanitize($st['matricule']) ?> • <?= sanitize($st['class_name'] ?? 'Aucune classe') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= sanitize($st['line_name'] ?? 'Non assigné') ?></td>
                                    <td class="fw-semibold"><?= formatMoney($st['total_expected']) ?></td>
                                    <td class="fw-bold text-success"><?= formatMoney($st['total_paid']) ?></td>
                                    <td class="fw-bold <?= $reste > 0 ? 'text-danger' : 'text-success' ?>"><?= formatMoney($reste) ?></td>
                                    <td>
                                        <?php if ($reste == 0 && $st['total_expected'] > 0): ?>
                                            <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Soldé</span>
                                        <?php elseif ($st['total_paid'] > 0): ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>En cours</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="bi bi-exclamation-circle me-1"></i>Aucun paiement</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-cash me-1"></i>Gérer Paiements
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

