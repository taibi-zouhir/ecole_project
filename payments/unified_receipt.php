<?php
// payments/unified_receipt.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();
$receiptId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT r.*, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM unified_receipts r
    JOIN students s ON r.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE r.id = :id
");
$stmt->execute([':id' => $receiptId]);
$receipt = $stmt->fetch();

if (!$receipt) {
    die("Reçu introuvable.");
}

$stmtItems = $db->prepare("SELECT * FROM unified_receipt_items WHERE receipt_id = :rid ORDER BY id ASC");
$stmtItems->execute([':rid' => $receiptId]);
$items = $stmtItems->fetchAll();

$formationItems = [];
$inscriptionItems = [];
$transportItems = [];

foreach ($items as $item) {
    switch ($item['item_type']) {
        case 'formation': $formationItems[] = $item; break;
        case 'inscription': $inscriptionItems[] = $item; break;
        case 'transport': $transportItems[] = $item; break;
    }
}

$isRtl = ($currentLang === 'ar');
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <title>Reçu_Unique_<?= sanitize($receipt['receipt_no']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f4f6f9; font-family: 'Outfit', 'Cairo', sans-serif; color: #1e293b; }
        .receipt-card { max-width: 850px; margin: 2rem auto; background: #ffffff; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.08); padding: 2.5rem; border: 1px solid #e2e8f0; }
        .receipt-header { border-bottom: 2px solid #e2e8f0; padding-bottom: 1.5rem; margin-bottom: 1.5rem; }
        .receipt-title { color: #4f46e5; font-weight: 700; }
        .info-box { background-color: #f8fafc; border-radius: 8px; padding: 1.5rem; border: 1px solid #e2e8f0; }
        .section-title { font-size: 1.1rem; font-weight: 600; color: #334155; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #cbd5e1; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .receipt-card { box-shadow: none !important; border: 0 !important; margin: 0 !important; max-width: 100% !important; padding: 0 !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="text-center my-3 no-print">
        <button onclick="window.print()" class="btn btn-primary btn-lg shadow-sm me-2">
            <i class="bi bi-printer me-1"></i> Imprimer le Reçu Unique
        </button>
        <a href="/payments/index.php?tab=unified" class="btn btn-outline-secondary btn-lg">
            <i class="bi bi-arrow-left me-1"></i> Retour
        </a>
    </div>

    <div class="receipt-card">
        <div class="receipt-header d-flex justify-content-between align-items-center">
            <div>
                <h3 class="fw-bold text-dark mb-1"><?= sanitize(SCHOOL_NAME) ?></h3>
                <p class="text-muted small mb-0"><i class="bi bi-geo-alt me-1"></i> <?= sanitize(SCHOOL_ADDRESS) ?></p>
                <p class="text-muted small mb-0"><i class="bi bi-telephone me-1"></i> <?= sanitize(SCHOOL_PHONE) ?> • <?= sanitize(SCHOOL_EMAIL) ?></p>
            </div>
            <div class="text-end">
                <h4 class="receipt-title mb-1">REÇU DE PAIEMENT UNIQUE</h4>
                <span class="badge bg-primary fs-5 px-3 py-2"><?= sanitize($receipt['receipt_no']) ?></span>
                <p class="text-muted small mt-2 mb-0">Date d'édition : <strong><?= formatDate($receipt['payment_date']) ?></strong></p>
            </div>
        </div>

        <div class="info-box mb-4">
            <div class="row g-3">
                <div class="col-6">
                    <small class="text-muted d-block fw-bold text-uppercase">Élève</small>
                    <strong class="fs-5 text-dark"><?= sanitize($receipt['first_name'] . ' ' . $receipt['last_name']) ?></strong>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted d-block fw-bold text-uppercase">Classe</small>
                    <strong class="fs-5 text-dark"><?= sanitize($receipt['class_name'] ?? '-') ?></strong>
                </div>
                <div class="col-6">
                    <small class="text-muted d-block fw-bold text-uppercase">Matricule</small>
                    <span class="fw-semibold text-dark"><?= sanitize($receipt['matricule']) ?></span>
                </div>
                <div class="col-6 text-end">
                    <small class="text-muted d-block fw-bold text-uppercase">Date du paiement</small>
                    <span class="fw-semibold text-dark"><?= formatDate($receipt['payment_date']) ?></span>
                </div>
            </div>
        </div>

        <?php if (!empty($formationItems)): ?>
            <h5 class="section-title text-success"><i class="bi bi-journal-check me-2"></i>Frais de formation</h5>
            <table class="table table-sm table-bordered mb-4">
                <thead class="table-light">
                    <tr>
                        <th>Mois</th>
                        <th class="text-end">Montant dû</th>
                        <th class="text-end">Montant payé</th>
                        <th class="text-end">Reste</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($formationItems as $item): ?>
                        <tr>
                            <td><?= sanitize($item['month_label']) ?></td>
                            <td class="text-end text-muted"><?= formatMoney($item['amount_due']) ?></td>
                            <td class="text-end fw-semibold"><?= formatMoney($item['amount_paid']) ?></td>
                            <td class="text-end text-danger"><?= formatMoney($item['amount_remaining']) ?></td>
                            <td class="text-center">
                                <?php if ($item['status'] === 'paid'): ?>
                                    <span class="text-success fw-bold">Payé</span>
                                <?php elseif ($item['status'] === 'partial'): ?>
                                    <span class="text-warning fw-bold">Partiel</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold">Non payé</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (!empty($inscriptionItems)): ?>
            <h5 class="section-title text-info"><i class="bi bi-person-badge me-2"></i>Frais d'inscription</h5>
            <table class="table table-sm table-bordered mb-4">
                <thead class="table-light">
                    <tr>
                        <th>Désignation</th>
                        <th class="text-end">Montant dû</th>
                        <th class="text-end">Montant payé</th>
                        <th class="text-end">Reste</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($inscriptionItems as $item): ?>
                        <tr>
                            <td><?= sanitize($item['month_label']) ?></td>
                            <td class="text-end text-muted"><?= formatMoney($item['amount_due']) ?></td>
                            <td class="text-end fw-semibold"><?= formatMoney($item['amount_paid']) ?></td>
                            <td class="text-end text-danger"><?= formatMoney($item['amount_remaining']) ?></td>
                            <td class="text-center">
                                <?php if ($item['status'] === 'paid'): ?>
                                    <span class="text-success fw-bold">Payé</span>
                                <?php elseif ($item['status'] === 'partial'): ?>
                                    <span class="text-warning fw-bold">Partiel</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold">Non payé</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (!empty($transportItems)): ?>
            <h5 class="section-title text-warning"><i class="bi bi-bus-front me-2"></i>Frais de transport</h5>
            <table class="table table-sm table-bordered mb-4">
                <thead class="table-light">
                    <tr>
                        <th>Mois</th>
                        <th class="text-end">Montant dû</th>
                        <th class="text-end">Montant payé</th>
                        <th class="text-end">Reste</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transportItems as $item): ?>
                        <tr>
                            <td><?= sanitize($item['month_label']) ?></td>
                            <td class="text-end text-muted"><?= formatMoney($item['amount_due']) ?></td>
                            <td class="text-end fw-semibold"><?= formatMoney($item['amount_paid']) ?></td>
                            <td class="text-end text-danger"><?= formatMoney($item['amount_remaining']) ?></td>
                            <td class="text-center">
                                <?php if ($item['status'] === 'paid'): ?>
                                    <span class="text-success fw-bold">Payé</span>
                                <?php elseif ($item['status'] === 'partial'): ?>
                                    <span class="text-warning fw-bold">Partiel</span>
                                <?php else: ?>
                                    <span class="text-danger fw-bold">Non payé</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="row mt-5">
            <div class="col-md-6">
                <!-- Signature area -->
                <div class="mt-4">
                    <p class="text-muted mb-5">Signature / Cachet :</p>
                    <div style="border-bottom: 1px solid #cbd5e1; width: 200px;"></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="bg-light p-4 rounded border text-end">
                    <h6 class="text-muted mb-2 text-uppercase fw-bold">Total</h6>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total dû:</span>
                        <span><?= formatMoney($receipt['grand_total'] + $receipt['grand_remaining']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3 pb-3 border-bottom">
                        <span class="text-muted">Total restant:</span>
                        <span class="text-danger"><?= formatMoney($receipt['grand_remaining']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold fs-5">Total Payé:</span>
                        <span class="fs-4 fw-bold text-success"><?= formatMoney($receipt['grand_total']) ?></span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-5 text-muted small">
            Merci de votre confiance. Ce reçu fait foi de paiement global.
        </div>
    </div>
</div>

</body>
</html>
