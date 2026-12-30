<?php
// payments/receipt.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();
$paymentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT p.*, 
           s.first_name, s.last_name, s.matricule, s.cin,
           e.final_amount, e.formation, e.id as enrollment_id
    FROM payments p
    JOIN students s ON p.student_id = s.id
    JOIN enrollments e ON p.enrollment_id = e.id
    WHERE p.id = :id
");
$stmt->execute([':id' => $paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Reçu introuvable.");
}

// Calculate old balance and new balance
$stmtTotalPrior = $db->prepare("
    SELECT SUM(amount) 
    FROM payments 
    WHERE enrollment_id = :eid AND id <= :pid
");
$stmtTotalPrior->execute([':eid' => $payment['enrollment_id'], ':pid' => $paymentId]);
$cumulatedPaid = (float)($stmtTotalPrior->fetchColumn() ?? 0);

$finalAmount = (float)$payment['final_amount'];
$newBalance = max(0, $finalAmount - $cumulatedPaid);
$oldBalance = $newBalance + (float)$payment['amount'];

$isRtl = ($currentLang === 'ar');
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <title>Reçu_<?= sanitize($payment['receipt_no']) ?></title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Outfit', 'Cairo', sans-serif;
            color: #1e293b;
        }
        .receipt-card {
            max-width: 750px;
            margin: 2rem auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            padding: 2.5rem;
            border: 1px solid #e2e8f0;
        }
        .receipt-header {
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .receipt-title {
            color: #4f46e5;
            font-weight: 700;
        }
        .info-box {
            background-color: #f8fafc;
            border-radius: 8px;
            padding: 1rem;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .receipt-card {
                box-shadow: none !important;
                border: 1px solid #000 !important;
                margin: 0 !important;
                max-width: 100% !important;
                padding: 1.5rem !important;
            }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Action buttons (Hidden on Print) -->
    <div class="text-center my-3 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow-sm me-2">
            <i class="bi bi-printer me-1"></i> Imprimer le Reçu
        </button>
        <a href="/payments/student_finance.php?student_id=<?= $payment['student_id'] ?>" class="btn btn-outline-secondary btn-lg">
            <i class="bi bi-arrow-left me-1"></i> Retour à la finance
        </a>
    </div>

    <!-- Receipt Container -->
    <div class="receipt-card">
        <div class="receipt-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-1"><?= sanitize(SCHOOL_NAME) ?></h3>
                <p class="text-muted small mb-0"><i class="bi bi-geo-alt me-1"></i> <?= sanitize(SCHOOL_ADDRESS) ?></p>
                <p class="text-muted small mb-0"><i class="bi bi-telephone me-1"></i> <?= sanitize(SCHOOL_PHONE) ?> • <?= sanitize(SCHOOL_EMAIL) ?></p>
            </div>
            <div class="text-end">
                <h4 class="receipt-title mb-1"><?= __('receipt') ?></h4>
                <span class="badge bg-primary fs-6 px-3 py-2"><?= sanitize($payment['receipt_no']) ?></span>
                <p class="text-muted small mt-2 mb-0">Date: <strong><?= formatDate($payment['payment_date']) ?></strong></p>
            </div>
        </div>

        <!-- Student Info Box -->
        <div class="info-box mb-4">
            <div class="row g-2">
                <div class="col-6">
                    <small class="text-muted d-block"><?= __('students') ?></small>
                    <strong class="fs-5 text-dark"><?= sanitize($payment['first_name'] . ' ' . $payment['last_name']) ?></strong>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted d-block"><?= __('matricule') ?></small>
                    <strong class="fs-5 text-dark"><?= sanitize($payment['matricule']) ?></strong>
                </div>
                <div class="col-12 mt-2">
                    <small class="text-muted d-block"><?= __('formation') ?></small>
                    <span class="fw-semibold text-dark"><?= sanitize($payment['formation'] ?? 'Formation Générale') ?></span>
                </div>
            </div>
        </div>

        <!-- Payment Details Table -->
        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Désignation / Mois concerné</th>
                    <th>Mode de règlement</th>
                    <th class="text-end">Montant Versé</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong>Règlement des frais de scolarité</strong>
                        <?php if (!empty($payment['month_covered'])): ?>
                            <br><small class="text-muted">Mois : <?= sanitize($payment['month_covered']) ?></small>
                        <?php endif; ?>
                        <?php if (!empty($payment['notes'])): ?>
                            <br><small class="text-muted">Note : <?= sanitize($payment['notes']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-info text-dark"><?= __($payment['payment_mode']) ?></span></td>
                    <td class="text-end fw-bold fs-5 text-success"><?= formatMoney($payment['amount']) ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Balance Summary -->
        <div class="row g-3 mb-5">
            <div class="col-6 offset-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td class="text-muted"><?= __('old_balance') ?>:</td>
                        <td class="text-end fw-semibold"><?= formatMoney($oldBalance) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('paid_amount') ?>:</td>
                        <td class="text-end fw-bold text-success">- <?= formatMoney($payment['amount']) ?></td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold text-dark"><?= __('new_balance') ?>:</td>
                        <td class="text-end fw-bold text-danger fs-6"><?= formatMoney($newBalance) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Signatures Footer -->
        <div class="row text-center mt-5 pt-3 border-top">
            <div class="col-6">
                <small class="text-muted d-block mb-4">Signature de l'Étudiant / Tuteur</small>
                <div style="height: 50px;"></div>
            </div>
            <div class="col-6">
                <small class="text-muted d-block mb-4"><?= __('signature_stamp') ?></small>
                <div style="height: 50px;"></div>
            </div>
        </div>

        <div class="text-center mt-4">
            <small class="text-muted">Merci de votre confiance. Ce reçu fait foi de versement.</small>
        </div>
    </div>
</div>

</body>
</html>
