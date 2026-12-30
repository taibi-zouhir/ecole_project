<?php
// payments/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// 1. Fetch data for Payment History Tab
$search = trim($_GET['q'] ?? '');
$mode = trim($_GET['mode'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.receipt_no LIKE :q OR s.first_name LIKE :q OR s.last_name LIKE :q OR s.matricule LIKE :q)";
    $params[':q'] = "%$search%";
}
if ($mode !== '') {
    $where[] = "p.payment_mode = :m";
    $params[':m'] = $mode;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$sql = "
    SELECT p.*, s.first_name, s.last_name, s.matricule, e.formation
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN enrollments e ON p.enrollment_id = e.id
    $whereSql
    ORDER BY p.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// 2. Fetch data for Schedules Tab
$stmtLatestEnr = $db->query("
    SELECT s.id as student_id, s.first_name, s.last_name, s.matricule, 
           e.id as enrollment_id, e.formation, e.final_amount
    FROM students s
    JOIN (
        SELECT student_id, MAX(id) as max_id FROM enrollments GROUP BY student_id
    ) latest ON s.id = latest.student_id
    JOIN enrollments e ON latest.max_id = e.id
    ORDER BY s.first_name ASC
");
$studentsWithFormation = $stmtLatestEnr->fetchAll();

// 3. Fetch ALL payments (formation + inscription + transport) for unified receipt tab
$allPayments = [];

// Formation payments
$stmtFormation = $db->query("
    SELECT p.id, 'formation' as pay_type, p.student_id, s.first_name, s.last_name, s.matricule,
           p.receipt_no, p.amount, p.payment_date, p.month_covered, p.payment_mode, 'Formation' as category
    FROM payments p
    JOIN students s ON p.student_id = s.id
    ORDER BY p.id DESC
");
foreach ($stmtFormation->fetchAll() as $fp) {
    $allPayments[] = $fp;
}

// Registration payments
$stmtReg = $db->query("
    SELECT r.id, 'inscription' as pay_type, r.student_id, s.first_name, s.last_name, s.matricule,
           r.receipt_no, r.paid_amount as amount, r.payment_date, 'Inscription' as month_covered, r.payment_mode, 'Inscription' as category
    FROM registration_fees r
    JOIN students s ON r.student_id = s.id
    WHERE r.paid_amount > 0
    ORDER BY r.id DESC
");
foreach ($stmtReg->fetchAll() as $rp) {
    $allPayments[] = $rp;
}

// Transport payments
$stmtTransport = $db->query("
    SELECT tp.id, 'transport' as pay_type, tp.student_id, s.first_name, s.last_name, s.matricule,
           tp.receipt_no, tp.paid_amount as amount, tp.payment_date, (tp.month_name || ' ' || tp.month_year) as month_covered, tp.payment_mode, 'Transport' as category
    FROM transport_payments tp
    JOIN students s ON tp.student_id = s.id
    WHERE tp.paid_amount > 0
    ORDER BY tp.id DESC
");
foreach ($stmtTransport->fetchAll() as $tp) {
    $allPayments[] = $tp;
}

$flash = getFlash();

// Check if we should keep history tab active
$activeTab = isset($_GET['tab']) ? $_GET['tab'] : (($search !== '' || $mode !== '') ? 'history' : 'schedules');
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-cash-stack text-success me-2"></i>Frais de Formation</h3>
            <p class="text-muted mb-0">Suivi des échéanciers et historique des versements</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/payments/export_excel.php" class="btn btn-outline-success shadow-sm">
                <i class="bi bi-file-earmark-excel me-1"></i> Exporter en Excel
            </a>
            <a href="/payments/create.php" class="btn btn-success shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> <?= __('add_payment') ?>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4" id="paymentsTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'schedules' ? 'active' : '' ?>" id="schedules-tab" data-bs-toggle="tab" data-bs-target="#schedules" type="button" role="tab">
                <i class="bi bi-calendar-check me-2"></i>Suivi des Échéanciers
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'history' ? 'active' : '' ?>" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">
                <i class="bi bi-clock-history me-2"></i>Historique des Versements
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'unified' ? 'active' : '' ?>" id="unified-tab" data-bs-toggle="tab" data-bs-target="#unified" type="button" role="tab">
                <i class="bi bi-receipt-cutoff me-2"></i>Reçu Unique
            </button>
        </li>
    </ul>

    <div class="tab-content" id="paymentsTabContent">
        <!-- TAB 1: SCHEDULES -->
        <div class="tab-pane fade <?= $activeTab === 'schedules' ? 'show active' : '' ?>" id="schedules" role="tabpanel">
            <div class="card card-saas p-4">
                <div class="accordion" id="accordionStudents">
                    <?php if (empty($studentsWithFormation)): ?>
                        <div class="text-center text-muted py-4">Aucun étudiant inscrit à une formation.</div>
                    <?php else: ?>
                        <?php foreach ($studentsWithFormation as $index => $st): 
                            $schedules = getPaymentSchedule($st['enrollment_id']);
                            // Calculate total paid/rest for the accordion header
                            $totalExpected = 0;
                            $totalPaid = 0;
                            foreach ($schedules as $sc) {
                                $totalExpected += $sc['expected_amount'];
                                $totalPaid += $sc['paid_amount'];
                            }
                            $totalRest = max(0, $totalExpected - $totalPaid);
                            $progressPct = $totalExpected > 0 ? min(100, round(($totalPaid / $totalExpected) * 100)) : 0;
                            
                            $accId = "acc-" . $st['student_id'];
                            $headerId = "head-" . $st['student_id'];
                        ?>
                            <div class="accordion-item mb-3 border rounded shadow-sm">
                                <h2 class="accordion-header" id="<?= $headerId ?>">
                                    <button class="accordion-button collapsed py-3" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $accId ?>" aria-expanded="false" aria-controls="<?= $accId ?>">
                                        <div class="d-flex justify-content-between align-items-center w-100 pe-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width:40px;height:40px;">
                                                    <?= sanitize(strtoupper(substr($st['first_name'],0,1) . substr($st['last_name'],0,1))) ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-0 fw-bold"><?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?></h6>
                                                    <small class="text-muted"><?= sanitize($st['matricule']) ?> • <?= sanitize($st['formation']) ?></small>
                                                </div>
                                            </div>
                                            <div class="d-none d-md-flex align-items-center gap-4 text-end">
                                                <div>
                                                    <small class="text-muted d-block" style="font-size:0.75rem;">Payé</small>
                                                    <span class="text-success fw-bold"><?= formatMoney($totalPaid) ?></span>
                                                </div>
                                                <div>
                                                    <small class="text-muted d-block" style="font-size:0.75rem;">Reste</small>
                                                    <span class="text-danger fw-bold"><?= formatMoney($totalRest) ?></span>
                                                </div>
                                                <div style="width: 100px;">
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $progressPct ?>%;"></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="<?= $accId ?>" class="accordion-collapse collapse" aria-labelledby="<?= $headerId ?>" data-bs-parent="#accordionStudents">
                                    <div class="accordion-body bg-light">
                                        <form method="GET" action="/payments/create.php" id="form-<?= $st['student_id'] ?>">
                                            <input type="hidden" name="student_id" value="<?= $st['student_id'] ?>">
                                            <input type="hidden" name="months" id="months-<?= $st['student_id'] ?>" value="">
                                            
                                            <div class="input-group mb-3">
                                                <span class="input-group-text bg-light fw-semibold">Montant à payer</span>
                                                <input type="number" step="0.01" min="1" name="amount" id="amount-<?= $st['student_id'] ?>" class="form-control fw-bold text-primary" value="0" required>
                                                <span class="input-group-text"><?= CURRENCY ?></span>
                                            </div>
                                            
                                            <div class="table-responsive bg-white rounded border p-3">
                                                <table class="table table-sm table-hover align-middle mb-0">
                                                    <tbody>
                                                        <?php foreach ($schedules as $sched): ?>
                                                            <tr>
                                                                <td style="width: 30px;">
                                                                    <?php if ($sched['status'] === 'paid'): ?>
                                                                        <i class="bi bi-check-circle-fill text-success fs-5"></i>
                                                                    <?php else: ?>
                                                                        <input class="form-check-input month-cb-<?= $st['student_id'] ?>" type="checkbox" 
                                                                            value="<?= $sched['month_name'] ?>" 
                                                                            data-amount="<?= $sched['expected_amount'] - $sched['paid_amount'] ?>">
                                                                    <?php endif; ?>
                                                                </td>
                                                                <td class="fw-semibold"><?= sanitize($sched['month_label']) ?></td>
                                                                <td class="text-end">
                                                                    <?php if ($sched['status'] === 'paid'): ?>
                                                                        <span class="badge bg-success">Payé</span>
                                                                    <?php elseif ($sched['status'] === 'partial'): ?>
                                                                        <span class="badge bg-warning">Partiel (Reste <?= formatMoney($sched['expected_amount'] - $sched['paid_amount']) ?>)</span>
                                                                    <?php else: ?>
                                                                        <span class="badge bg-danger">Non Payé</span>
                                                                    <?php endif; ?>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="d-flex justify-content-between align-items-center mt-3">
                                                <a href="/payments/student_finance.php?student_id=<?= $st['student_id'] ?>" class="btn btn-outline-secondary btn-sm">
                                                    <i class="bi bi-wallet2 me-1"></i> Fiche Complète
                                                </a>
                                                <button type="button" class="btn btn-success" id="btn-pay-<?= $st['student_id'] ?>" disabled>
                                                    <i class="bi bi-credit-card me-1"></i> Procéder au paiement
                                                </button>
                                            </div>
                                        </form>

                                        <script>
                                            document.addEventListener('DOMContentLoaded', function() {
                                                const checkboxes_<?= $st['student_id'] ?> = document.querySelectorAll('.month-cb-<?= $st['student_id'] ?>');
                                                const btnPay_<?= $st['student_id'] ?> = document.getElementById('btn-pay-<?= $st['student_id'] ?>');
                                                const amountInput_<?= $st['student_id'] ?> = document.getElementById('amount-<?= $st['student_id'] ?>');
                                                const monthsInput_<?= $st['student_id'] ?> = document.getElementById('months-<?= $st['student_id'] ?>');
                                                const form_<?= $st['student_id'] ?> = document.getElementById('form-<?= $st['student_id'] ?>');

                                                checkboxes_<?= $st['student_id'] ?>.forEach(cb => {
                                                    cb.addEventListener('change', function() {
                                                        let total = 0;
                                                        let selectedMonths = [];
                                                        
                                                        checkboxes_<?= $st['student_id'] ?>.forEach(c => {
                                                            if (c.checked) {
                                                                total += parseFloat(c.getAttribute('data-amount'));
                                                                selectedMonths.push(c.value);
                                                            }
                                                        });
                                                        
                                                        amountInput_<?= $st['student_id'] ?>.value = total.toFixed(2);
                                                        monthsInput_<?= $st['student_id'] ?>.value = selectedMonths.join(', ');
                                                        
                                                        btnPay_<?= $st['student_id'] ?>.disabled = selectedMonths.length === 0;
                                                    });
                                                });

                                                btnPay_<?= $st['student_id'] ?>.addEventListener('click', function() {
                                                    if (!btnPay_<?= $st['student_id'] ?>.disabled) {
                                                        form_<?= $st['student_id'] ?>.submit();
                                                    }
                                                });
                                            });
                                        </script>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TAB 2: HISTORY -->
        <div class="tab-pane fade <?= $activeTab === 'history' ? 'show active' : '' ?>" id="history" role="tabpanel">
            <!-- Filter Card -->
            <div class="card card-saas p-3 mb-4">
                <form method="GET" action="/payments/index.php" class="row g-2 align-items-center">
                    <input type="hidden" name="tab" value="history">
                    <div class="col-12 col-md-6">
                        <input type="text" name="q" class="form-control" placeholder="Rechercher par n° reçu, étudiant ou matricule..." value="<?= sanitize($search) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <select name="mode" class="form-select">
                            <option value="">-- Tous les modes de paiement --</option>
                            <option value="cash" <?= ($mode === 'cash') ? 'selected' : '' ?>><?= __('cash') ?></option>
                            <option value="transfer" <?= ($mode === 'transfer') ? 'selected' : '' ?>><?= __('transfer') ?></option>
                            <option value="check" <?= ($mode === 'check') ? 'selected' : '' ?>><?= __('check') ?></option>
                            <option value="card" <?= ($mode === 'card') ? 'selected' : '' ?>><?= __('card') ?></option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-filter"></i> <?= __('filter') ?></button>
                        <a href="/payments/index.php?tab=history" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
                    </div>
                </form>
            </div>

            <!-- Table Card -->
            <div class="card card-saas p-4">
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('receipt_no') ?></th>
                                <th><?= __('students') ?></th>
                                <th><?= __('formation') ?></th>
                                <th>Mois</th>
                                <th><?= __('date') ?></th>
                                <th><?= __('paid_amount') ?></th>
                                <th><?= __('payment_mode') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Aucun règlement trouvé.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($p['receipt_no']) ?></span></td>
                                        <td class="fw-semibold">
                                            <a href="/students/view.php?id=<?= $p['student_id'] ?>" class="text-decoration-none text-dark">
                                                <?= sanitize($p['first_name'] . ' ' . $p['last_name']) ?>
                                            </a>
                                        </td>
                                        <td><?= sanitize($p['formation'] ?? '-') ?></td>
                                        <td>
                                            <?php 
                                            $months = array_map('trim', explode(',', $p['month_covered'] ?? ''));
                                            foreach ($months as $m) {
                                                if (!empty($m)) {
                                                    echo '<span class="badge bg-primary bg-opacity-10 text-primary me-1">' . sanitize(getMonthLabel($m)) . '</span>';
                                                }
                                            }
                                            ?>
                                        </td>
                                        <td><?= formatDate($p['payment_date']) ?></td>
                                        <td class="fw-bold text-success"><?= formatMoney($p['amount']) ?></td>
                                        <td>
                                            <span class="badge bg-info bg-opacity-10 text-info">
                                                <?= __($p['payment_mode']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="/payments/receipt.php?id=<?= $p['id'] ?>" class="btn btn-light border" title="<?= __('print_receipt') ?>"><i class="bi bi-printer"></i></a>
                                                <?php if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin'): ?>
                                                    <a href="/payments/edit.php?id=<?= $p['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                                    <a href="/payments/delete.php?id=<?= $p['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 3: UNIFIED RECEIPT -->
        <div class="tab-pane fade <?= $activeTab === 'unified' ? 'show active' : '' ?>" id="unified" role="tabpanel">
            <div class="card card-saas p-4 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                    <div>
                        <h5 class="fw-bold mb-1"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Tous les paiements</h5>
                        <p class="text-muted mb-0">Sélectionnez plusieurs paiements du même élève pour générer un reçu unique</p>
                    </div>
                    <button type="button" class="btn btn-primary shadow-sm" id="btn-generate-unified" disabled>
                        <i class="bi bi-file-earmark-text me-1"></i> Générer un reçu unique
                    </button>
                </div>

                <!-- Error message for multi-student selection -->
                <div class="alert alert-danger mb-3" id="unified-error" style="display:none;">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <strong>Vous ne pouvez regrouper que les paiements du même élève dans un seul reçu.</strong>
                </div>

                <!-- Selection summary -->
                <div class="alert alert-info border-0 bg-primary bg-opacity-10 mb-3" id="unified-summary" style="display:none;">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="bi bi-check2-square me-1"></i> <span id="unified-count">0</span> paiement(s) sélectionné(s)</strong>
                            <span class="ms-2" id="unified-student-name"></span>
                        </div>
                        <span class="badge bg-primary fs-6 px-3 py-2" id="unified-total">0,00 <?= CURRENCY ?></span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th style="width:36px;">
                                    <input type="checkbox" id="unified-check-all" class="form-check-input">
                                </th>
                                <th>Catégorie</th>
                                <th>Étudiant</th>
                                <th>Désignation</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>N° Reçu</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($allPayments)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Aucun paiement trouvé.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($allPayments as $ap): ?>
                                    <tr>
                                        <td>
                                            <input type="checkbox" class="form-check-input unified-cb"
                                                data-type="<?= sanitize($ap['pay_type']) ?>"
                                                data-id="<?= $ap['id'] ?>"
                                                data-student-id="<?= $ap['student_id'] ?>"
                                                data-student-name="<?= sanitize($ap['first_name'] . ' ' . $ap['last_name']) ?>"
                                                data-amount="<?= (float)$ap['amount'] ?>"
                                                data-designation="<?= sanitize($ap['month_covered'] ?? '') ?>">
                                        </td>
                                        <td>
                                            <?php
                                            $catBadge = match($ap['pay_type']) {
                                                'formation' => 'bg-success',
                                                'inscription' => 'bg-info',
                                                'transport' => 'bg-warning text-dark',
                                                default => 'bg-secondary'
                                            };
                                            ?>
                                            <span class="badge <?= $catBadge ?>"><?= sanitize($ap['category']) ?></span>
                                        </td>
                                        <td class="fw-semibold"><?= sanitize($ap['first_name'] . ' ' . $ap['last_name']) ?></td>
                                        <td>
                                            <?php if ($ap['pay_type'] === 'formation'): ?>
                                                <?php 
                                                $coveredMonths = array_map('trim', explode(',', $ap['month_covered'] ?? ''));
                                                foreach ($coveredMonths as $cm) {
                                                    if (!empty($cm)) {
                                                        echo '<span class="badge bg-primary bg-opacity-10 text-primary me-1">' . sanitize(getMonthLabel($cm)) . '</span>';
                                                    }
                                                }
                                                ?>
                                            <?php else: ?>
                                                <?= sanitize($ap['month_covered'] ?? '-') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= formatDate($ap['payment_date'] ?? '') ?></td>
                                        <td class="fw-bold text-success"><?= formatMoney($ap['amount']) ?></td>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($ap['receipt_no'] ?? '-') ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Hidden form for unified receipt generation -->
<form method="POST" action="/payments/generate_unified_receipt.php" id="unified-receipt-form" style="display:none;">
    <input type="hidden" name="student_id" id="unified-student-id">
    <input type="hidden" name="formation_ids" id="unified-formation-ids">
    <input type="hidden" name="inscription_ids" id="unified-inscription-ids">
    <input type="hidden" name="transport_ids" id="unified-transport-ids">
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ─── Unified Receipt Tab Logic ─────────────────────────────────────────
    const checkAll = document.getElementById('unified-check-all');
    const btnGenerate = document.getElementById('btn-generate-unified');
    const errorDiv = document.getElementById('unified-error');
    const summaryDiv = document.getElementById('unified-summary');
    const countSpan = document.getElementById('unified-count');
    const studentNameSpan = document.getElementById('unified-student-name');
    const totalSpan = document.getElementById('unified-total');
    const form = document.getElementById('unified-receipt-form');

    function updateUnifiedUI() {
        const checked = document.querySelectorAll('.unified-cb:checked');
        errorDiv.style.display = 'none';
        
        if (checked.length === 0) {
            summaryDiv.style.display = 'none';
            btnGenerate.disabled = true;
            return;
        }

        // Check if all belong to the same student
        const studentIds = new Set();
        let total = 0;
        let studentName = '';
        const formationIds = [];
        const inscriptionIds = [];
        const transportIds = [];

        checked.forEach(cb => {
            studentIds.add(cb.dataset.studentId);
            total += parseFloat(cb.dataset.amount);
            studentName = cb.dataset.studentName;

            switch(cb.dataset.type) {
                case 'formation': formationIds.push(cb.dataset.id); break;
                case 'inscription': inscriptionIds.push(cb.dataset.id); break;
                case 'transport': transportIds.push(cb.dataset.id); break;
            }
        });

        if (studentIds.size > 1) {
            errorDiv.style.display = 'block';
            summaryDiv.style.display = 'none';
            btnGenerate.disabled = true;
            return;
        }

        countSpan.textContent = checked.length;
        studentNameSpan.innerHTML = `— <strong>${studentName}</strong>`;
        totalSpan.textContent = total.toFixed(2).replace('.', ',') + ' <?= CURRENCY ?>';
        summaryDiv.style.display = 'block';
        btnGenerate.disabled = false;

        // Store data in hidden form
        document.getElementById('unified-student-id').value = [...studentIds][0];
        document.getElementById('unified-formation-ids').value = formationIds.join(',');
        document.getElementById('unified-inscription-ids').value = inscriptionIds.join(',');
        document.getElementById('unified-transport-ids').value = transportIds.join(',');
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            document.querySelectorAll('.unified-cb').forEach(cb => cb.checked = this.checked);
            updateUnifiedUI();
        });
    }

    document.querySelectorAll('.unified-cb').forEach(cb => {
        cb.addEventListener('change', updateUnifiedUI);
    });

    if (btnGenerate) {
        btnGenerate.addEventListener('click', function() {
            if (!btnGenerate.disabled) {
                form.submit();
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
