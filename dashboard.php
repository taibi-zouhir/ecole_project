<?php
// dashboard.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

$db = getDB();

// 1. Total Students Count
$totalStudents = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();

// 2. Total Teachers Count
$totalTeachers = $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();

// 3. Total Classes Count
$totalClasses = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();

// 4. Total Payments Paid
$totalPaid = $db->query("SELECT SUM(amount) FROM payments")->fetchColumn() ?: 0;

// 5. Total Debt (Sum of (final_amount - total_paid) per enrollment)
$stmtDebt = $db->query("
    SELECT SUM(e.final_amount - IFNULL(p.total_p, 0)) 
    FROM enrollments e
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p 
    ON e.id = p.enrollment_id
");
$totalDebt = max(0, $stmtDebt->fetchColumn() ?: 0);

// 6. Monthly Absences
$currentMonthYear = date('Y-m');
$stmtAbs = $db->prepare("SELECT COUNT(*) FROM attendance_students WHERE strftime('%Y-%m', date) = :my AND status = 'absent'");
$stmtAbs->execute([':my' => $currentMonthYear]);
$monthlyAbsences = $stmtAbs->fetchColumn();

// Recent Payments
$stmtRecentPayments = $db->query("
    SELECT p.*, s.first_name, s.last_name, s.matricule, e.formation
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN enrollments e ON p.enrollment_id = e.id
    ORDER BY p.id DESC LIMIT 5
");
$recentPayments = $stmtRecentPayments->fetchAll();

// Overdue Students (Enrollments with remaining balance > 0)
$stmtOverdue = $db->query("
    SELECT s.id as student_id, s.first_name, s.last_name, s.phone, c.name as class_name, e.final_amount, IFNULL(p.total_p, 0) as paid_p, (e.final_amount - IFNULL(p.total_p, 0)) as debt
    FROM enrollments e
    JOIN students s ON e.student_id = s.id
    LEFT JOIN classes c ON e.class_id = c.id
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p ON e.id = p.enrollment_id
    WHERE (e.final_amount - IFNULL(p.total_p, 0)) > 0
    ORDER BY debt DESC LIMIT 5
");
$overdueStudents = $stmtOverdue->fetchAll();

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Title & Quick Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><?= __('dashboard') ?></h3>
            <p class="text-muted mb-0"><?= __('school_info') ?>: <strong><?= sanitize(SCHOOL_NAME) ?></strong> (<?= sanitize(ACADEMIC_YEAR) ?>)</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/students/create.php" class="btn btn-primary shadow-sm"><i class="bi bi-person-plus me-1"></i> <?= __('new_student') ?></a>
            <a href="/payments/create.php" class="btn btn-success shadow-sm"><i class="bi bi-cash-card me-1"></i> <?= __('new_payment') ?></a>
            <a href="/attendance/students.php" class="btn btn-warning text-white shadow-sm"><i class="bi bi-calendar-check me-1"></i> <?= __('record_absence') ?></a>
        </div>
    </div>

    <!-- KPI Metrics Grid -->
    <div class="row g-3 mb-4">
        <!-- Students -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-blue">
                <p><?= __('total_students') ?></p>
                <h3><?= number_format($totalStudents) ?></h3>
                <i class="bi bi-mortarboard stat-icon"></i>
            </div>
        </div>
        <!-- Teachers -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-purple">
                <p><?= __('total_teachers') ?></p>
                <h3><?= number_format($totalTeachers) ?></h3>
                <i class="bi bi-person-badge stat-icon"></i>
            </div>
        </div>
        <!-- Classes -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-teal">
                <p><?= __('total_classes') ?></p>
                <h3><?= number_format($totalClasses) ?></h3>
                <i class="bi bi-building stat-icon"></i>
            </div>
        </div>
        <!-- Paid Amount -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-green">
                <p><?= __('total_paid') ?></p>
                <h3><?= formatMoney($totalPaid) ?></h3>
                <i class="bi bi-cash-stack stat-icon"></i>
            </div>
        </div>
        <!-- Remaining Debt -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-red">
                <p><?= __('total_debt') ?></p>
                <h3><?= formatMoney($totalDebt) ?></h3>
                <i class="bi bi-exclamation-triangle stat-icon"></i>
            </div>
        </div>
        <!-- Absences -->
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card bg-orange">
                <p><?= __('monthly_absences') ?></p>
                <h3><?= number_format($monthlyAbsences) ?></h3>
                <i class="bi bi-calendar-x stat-icon"></i>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-graph-up text-primary me-2"></i><?= __('revenue_vs_debt_chart') ?></h5>
                <canvas id="financialChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-info me-2"></i><?= __('attendance_repartition') ?></h5>
                <canvas id="attendanceChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-4">
        <!-- Recent Payments Table -->
        <div class="col-12 col-xl-7">
            <div class="card card-saas p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-success me-2"></i><?= __('recent_payments') ?></h5>
                    <a href="/payments/index.php" class="btn btn-sm btn-outline-primary"><?= __('view') ?> tout</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('receipt_no') ?></th>
                                <th><?= __('full_name') ?></th>
                                <th><?= __('date') ?></th>
                                <th><?= __('paid_amount') ?></th>
                                <th><?= __('payment_mode') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentPayments)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-3">Aucun règlement enregistré.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentPayments as $p): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($p['receipt_no']) ?></span></td>
                                        <td class="fw-semibold"><?= sanitize($p['first_name'] . ' ' . $p['last_name']) ?></td>
                                        <td><?= formatDate($p['payment_date']) ?></td>
                                        <td class="fw-bold text-success"><?= formatMoney($p['amount']) ?></td>
                                        <td>
                                            <span class="badge bg-info bg-opacity-10 text-info">
                                                <?= __($p['payment_mode']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="/payments/receipt.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-light border" title="<?= __('print_receipt') ?>">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Overdue Alerts -->
        <div class="col-12 col-xl-5">
            <div class="card card-saas p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0 text-danger"><i class="bi bi-exclamation-octagon me-2"></i><?= __('overdue_alerts') ?></h5>
                    <span class="badge bg-danger"><?= count($overdueStudents) ?></span>
                </div>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('students') ?></th>
                                <th><?= __('assigned_class') ?></th>
                                <th><?= __('remaining_amount') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($overdueStudents)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Aucune dette en retard 🎉</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($overdueStudents as $os): ?>
                                    <tr>
                                        <td class="fw-semibold">
                                            <a href="/payments/student_finance.php?student_id=<?= $os['student_id'] ?>" class="text-decoration-none text-dark">
                                                <?= sanitize($os['first_name'] . ' ' . $os['last_name']) ?>
                                            </a>
                                        </td>
                                        <td><small class="text-muted"><?= sanitize($os['class_name'] ?? '-') ?></small></td>
                                        <td class="fw-bold text-danger"><?= formatMoney($os['debt']) ?></td>
                                        <td>
                                            <a href="/payments/create.php?student_id=<?= $os['student_id'] ?>" class="btn btn-sm btn-success">
                                                <i class="bi bi-cash me-1"></i> Rérer
                                            </a>
                                        </td>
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Financial Chart
    const ctxFin = document.getElementById('financialChart').getContext('2d');
    new Chart(ctxFin, {
        type: 'bar',
        data: {
            labels: ['Total Encaissements', 'Total Reste à Payer (Dettes)'],
            datasets: [{
                label: 'Montant (<?= CURRENCY ?>)',
                data: [<?= $totalPaid ?>, <?= $totalDebt ?>],
                backgroundColor: ['#10b981', '#ef4444'],
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            }
        }
    });

    // Attendance Chart
    const ctxAtt = document.getElementById('attendanceChart').getContext('2d');
    new Chart(ctxAtt, {
        type: 'doughnut',
        data: {
            labels: ['Absences ce mois', 'Autres jours'],
            datasets: [{
                data: [<?= $monthlyAbsences ?>, <?= max(1, 100 - $monthlyAbsences) ?>],
                backgroundColor: ['#f59e0b', '#3b82f6']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
