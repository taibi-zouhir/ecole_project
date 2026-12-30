<?php
// payments/student_finance.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$studentId = (int)($_GET['student_id'] ?? 0);

$stmt = $db->prepare("
    SELECT st.*, cl.name as class_name
    FROM students st
    LEFT JOIN classes cl ON st.class_id = cl.id
    WHERE st.id = :id
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash("Étudiant introuvable.", "danger");
    redirect('/students/index.php');
}

$finance = getStudentGlobalFinance($studentId);
$flash = getFlash();

$hasFinances = ($finance['inscription']['final_amount'] > 0 || $finance['formation']['has_enrollment'] || $finance['transport']['uses_transport']);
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
            <h3 class="fw-bold mb-1">
                <i class="bi bi-wallet2 text-success me-2"></i>
                Fiche Financière Globale : <?= sanitize($student['first_name'] . ' ' . $student['last_name']) ?>
            </h3>
            <p class="text-muted mb-0">Matricule: <strong><?= sanitize($student['matricule']) ?></strong> • Classe: <strong><?= sanitize($student['class_name'] ?? 'Non affecté') ?></strong></p>
        </div>
        <div class="d-flex gap-2">
            <a href="/students/view.php?id=<?= $studentId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Fiche Étudiant</a>
        </div>
    </div>

    <?php if (!$hasFinances): ?>
        <div class="card card-saas p-5 text-center text-muted">
            <i class="bi bi-cash-coin display-3 text-warning mb-3"></i>
            <h5>Aucune donnée financière pour cet étudiant.</h5>
            <p>Veuillez l'inscrire, définir des frais d'inscription ou l'affecter au transport.</p>
        </div>
    <?php else: ?>
        <div class="d-flex justify-content-end mb-4">
            <form method="POST" action="/payments/generate_unified_receipt.php" id="form-finance-unified">
                <input type="hidden" name="student_id" value="<?= $studentId ?>">
                <input type="hidden" name="formation_ids" id="unified-formation-ids" value="">
                <input type="hidden" name="inscription_ids" id="unified-inscription-ids" value="">
                <input type="hidden" name="transport_ids" id="unified-transport-ids" value="">
                
                <button type="button" class="btn btn-primary" onclick="generateFinanceUnified()">
                    <i class="bi bi-receipt-cutoff me-1"></i> Générer un reçu global de tous les paiements
                </button>
            </form>
            <script>
                function generateFinanceUnified() {
                    // Fetch all payments for this student and generate receipt
                    // Simple redirect to a GET endpoint to fetch all and convert to POST,
                    // or dynamically fetch IDs if needed. Since we want all payments:
                    window.location.href = "/payments/index.php?tab=unified&q=<?= urlencode($student['matricule']) ?>";
                }
            </script>
        </div>

        <!-- Global Progress -->
        <div class="card card-saas p-4 mb-4 border-top border-primary border-4">
            <div class="row align-items-center">
                <div class="col-md-4 text-center border-end">
                    <h5 class="text-muted mb-1">Total à payer</h5>
                    <h3 class="fw-bold mb-0"><?= formatMoney($finance['totals']['grand_total']) ?></h3>
                </div>
                <div class="col-md-4 text-center border-end">
                    <h5 class="text-muted mb-1">Total Payé</h5>
                    <h3 class="fw-bold text-success mb-0"><?= formatMoney($finance['totals']['grand_paid']) ?></h3>
                </div>
                <div class="col-md-4 text-center">
                    <h5 class="text-muted mb-1">Reste à payer</h5>
                    <h3 class="fw-bold text-danger mb-0"><?= formatMoney($finance['totals']['grand_rest']) ?></h3>
                </div>
            </div>
            
            <div class="mt-4">
                <div class="d-flex justify-content-between mb-1">
                    <span class="fw-bold">Progression des paiements globaux</span>
                    <span class="fw-bold text-primary"><?= $finance['totals']['percentage'] ?>%</span>
                </div>
                <div class="progress" style="height: 20px;">
                    <div class="progress-bar bg-primary progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $finance['totals']['percentage'] ?>%;"></div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <!-- Inscription Card -->
            <div class="col-12 col-xl-4">
                <div class="card card-saas h-100">
                    <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="bi bi-person-badge text-info me-2"></i>Frais d'inscription</h5>
                        <?php if ($finance['inscription']['remaining'] > 0): ?>
                            <a href="/registration/index.php" class="btn btn-sm btn-outline-info">Gérer</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                Montant
                                <span class="fw-bold"><?= formatMoney($finance['inscription']['final_amount']) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                Payé
                                <span class="fw-bold text-success"><?= formatMoney($finance['inscription']['paid_amount']) ?></span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                Reste
                                <span class="fw-bold text-danger"><?= formatMoney($finance['inscription']['remaining']) ?></span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Formation Card -->
            <div class="col-12 col-xl-4">
                <div class="card card-saas h-100">
                    <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="bi bi-journal-check text-success me-2"></i>Frais de formation</h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($finance['formation']['has_enrollment']): ?>
                            <ul class="list-group list-group-flush mb-4">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Montant Total
                                    <span class="fw-bold"><?= formatMoney($finance['formation']['final_amount']) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Payé
                                    <span class="fw-bold text-success"><?= formatMoney($finance['formation']['paid_amount']) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Reste
                                    <span class="fw-bold text-danger"><?= formatMoney($finance['formation']['remaining']) ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="text-center text-muted mt-3">Non inscrit à une formation.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <!-- Transport Card -->
            <div class="col-12 col-xl-4">
                <div class="card card-saas h-100">
                    <div class="card-header bg-white p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0"><i class="bi bi-bus-front text-warning me-2"></i>Frais de transport</h5>
                        <?php if ($finance['transport']['uses_transport'] && $finance['transport']['remaining'] > 0): ?>
                            <a href="/transport/payments/create.php?student_id=<?= $studentId ?>" class="btn btn-sm btn-outline-warning">Gérer</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($finance['transport']['uses_transport']): ?>
                            <ul class="list-group list-group-flush">
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Total Prévu
                                    <span class="fw-bold"><?= formatMoney($finance['transport']['total_expected']) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Payé
                                    <span class="fw-bold text-success"><?= formatMoney($finance['transport']['paid_amount']) ?></span>
                                </li>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                    Reste
                                    <span class="fw-bold text-danger"><?= formatMoney($finance['transport']['remaining']) ?></span>
                                </li>
                            </ul>
                        <?php else: ?>
                            <div class="text-center text-muted mt-3">N'utilise pas le transport.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
