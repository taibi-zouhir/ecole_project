<?php
// reports/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// 1. Total Encaissements
$totalPaid = $db->query("SELECT SUM(amount) FROM payments")->fetchColumn() ?: 0;

// 2. Total Debts
$stmtDebt = $db->query("
    SELECT SUM(e.final_amount - IFNULL(p.total_p, 0)) 
    FROM enrollments e
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p 
    ON e.id = p.enrollment_id
");
$totalDebt = max(0, $stmtDebt->fetchColumn() ?: 0);

// 3. Total Discounts
$totalDiscounts = $db->query("SELECT SUM(discount) FROM enrollments")->fetchColumn() ?: 0;

// 4. Students Count Fully Paid vs Debt
$stmtPaidStudents = $db->query("
    SELECT COUNT(*) 
    FROM enrollments e
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p ON e.id = p.enrollment_id
    WHERE (e.final_amount - IFNULL(p.total_p, 0)) <= 0
");
$countFullyPaid = $stmtPaidStudents->fetchColumn();

$stmtDebtStudents = $db->query("
    SELECT COUNT(*) 
    FROM enrollments e
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p ON e.id = p.enrollment_id
    WHERE (e.final_amount - IFNULL(p.total_p, 0)) > 0
");
$countWithDebt = $stmtDebtStudents->fetchColumn();

// 5. Payment Modes Breakdown
$stmtModes = $db->query("SELECT payment_mode, SUM(amount) as total_amount FROM payments GROUP BY payment_mode");
$modesBreakdown = $stmtModes->fetchAll(PDO::FETCH_KEY_PAIR);

// 6. Monthly Collections (Current Year)
$stmtMonthly = $db->query("
    SELECT strftime('%m', payment_date) as month, SUM(amount) as total 
    FROM payments 
    WHERE strftime('%Y', payment_date) = strftime('%Y', 'now') 
    GROUP BY month 
    ORDER BY month ASC
");
$monthlyData = $stmtMonthly->fetchAll(PDO::FETCH_KEY_PAIR);

$monthNames = ['01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr', '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Août', '09' => 'Sept', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc'];
$chartLabels = [];
$chartValues = [];

foreach ($monthNames as $mNum => $mLabel) {
    $chartLabels[] = $mLabel;
    $chartValues[] = $monthlyData[$mNum] ?? 0;
}

$flash = getFlash();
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
            <h3 class="fw-bold mb-1"><i class="bi bi-bar-chart-line text-primary me-2"></i><?= __('reports') ?></h3>
            <p class="text-muted mb-0">Statistiques financières et tableaux de synthèse globaux</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/payments/export_excel.php" class="btn btn-outline-success no-print"><i class="bi bi-file-earmark-excel me-1"></i> Exporter Paiements Excel</a>
            <button onclick="window.print()" class="btn btn-outline-secondary no-print"><i class="bi bi-printer me-1"></i> Imprimer le Rapport</button>
        </div>
    </div>

    <!-- KPI Summary Row -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-success border-4">
                <small class="text-muted d-block">Total Encaissements</small>
                <h3 class="fw-bold text-success mb-0"><?= formatMoney($totalPaid) ?></h3>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-danger border-4">
                <small class="text-muted d-block">Total Restant (Dettes)</small>
                <h3 class="fw-bold text-danger mb-0"><?= formatMoney($totalDebt) ?></h3>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-warning border-4">
                <small class="text-muted d-block">Total des Remises</small>
                <h3 class="fw-bold text-warning mb-0"><?= formatMoney($totalDiscounts) ?></h3>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-primary border-4">
                <small class="text-muted d-block">Étudiants à jour / En dette</small>
                <h3 class="fw-bold text-primary mb-0"><?= $countFullyPaid ?> / <span class="text-danger"><?= $countWithDebt ?></span></h3>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Recettes Mensuelles (Année en cours)</h5>
                <canvas id="reportMonthlyChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold mb-3"><i class="bi bi-pie-chart text-info me-2"></i>Mode de Règlement</h5>
                <canvas id="reportModeChart" style="max-height: 280px;"></canvas>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly chart
    const ctxM = document.getElementById('reportMonthlyChart').getContext('2d');
    new Chart(ctxM, {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Encaissements (<?= CURRENCY ?>)',
                data: <?= json_encode($chartValues) ?>,
                borderColor: '#4f46e5',
                backgroundColor: 'rgba(79, 70, 229, 0.1)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Mode chart
    const ctxP = document.getElementById('reportModeChart').getContext('2d');
    new Chart(ctxP, {
        type: 'pie',
        data: {
            labels: ['Espèces', 'Virement', 'Chèque', 'Carte', 'Autre'],
            datasets: [{
                data: [
                    <?= $modesBreakdown['cash'] ?? 0 ?>,
                    <?= $modesBreakdown['transfer'] ?? 0 ?>,
                    <?= $modesBreakdown['check'] ?? 0 ?>,
                    <?= $modesBreakdown['card'] ?? 0 ?>,
                    <?= $modesBreakdown['other'] ?? 0 ?>
                ],
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#6b7280']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
