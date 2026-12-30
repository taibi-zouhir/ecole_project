<?php
// registration/payment.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$id = (int)$_GET['id'];

$stmt = $db->prepare("
    SELECT r.*, s.first_name, s.last_name, s.matricule 
    FROM registration_fees r
    JOIN students s ON r.student_id = s.id
    WHERE r.id = :id
");
$stmt->execute([':id' => $id]);
$reg = $stmt->fetch();

if (!$reg) {
    setFlash("Frais d'inscription introuvables.", "danger");
    redirect('/registration/index.php');
}

$reste = max(0, $reg['final_amount'] - $reg['paid_amount']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)$_POST['amount'];
    $paymentMode = $_POST['payment_mode'];
    $notes = trim($_POST['notes']);
    
    if ($amount > 0 && $amount <= $reste) {
        $newPaid = $reg['paid_amount'] + $amount;
        $status = ($newPaid >= $reg['final_amount']) ? 'paid' : 'partial';
        $receiptNo = generateGenericReceiptNo('REGINS');
        $paymentDate = date('Y-m-d');
        
        // Mettre à jour registration_fees
        $stmtUp = $db->prepare("
            UPDATE registration_fees 
            SET paid_amount = :paid, status = :st, receipt_no = :rec, payment_mode = :pm, payment_date = :pd
            WHERE id = :id
        ");
        
        if ($stmtUp->execute([
            ':paid' => $newPaid,
            ':st' => $status,
            ':rec' => $receiptNo,
            ':pm' => $paymentMode,
            ':pd' => $paymentDate,
            ':id' => $id
        ])) {
            setFlash("Paiement enregistré avec succès. Reçu : " . $receiptNo, "success");
            redirect('/registration/receipt.php?id=' . $id);
        } else {
            setFlash("Erreur lors de l'enregistrement.", "danger");
        }
    } else {
        setFlash("Montant invalide.", "danger");
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Paiement : Frais d'inscription</h3>
            <p class="text-muted mb-0">Étudiant : <?= sanitize($reg['first_name'] . ' ' . $reg['last_name']) ?> (<?= sanitize($reg['matricule']) ?>)</p>
        </div>
        <a href="/registration/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="row g-4">
        <div class="col-md-5">
            <div class="card card-saas p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary me-2"></i>Détails</h5>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        Montant Final
                        <span class="fw-bold"><?= formatMoney($reg['final_amount']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        Déjà Payé
                        <span class="fw-bold text-success"><?= formatMoney($reg['paid_amount']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        Reste à Payer
                        <span class="fw-bold text-danger fs-5"><?= formatMoney($reste) ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card card-saas p-4">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Montant à Payer (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="amount" class="form-control" value="<?= $reste ?>" max="<?= $reste ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Mode de Paiement <span class="text-danger">*</span></label>
                            <select name="payment_mode" class="form-select" required>
                                <option value="cash">Espèces</option>
                                <option value="card">Carte Bancaire</option>
                                <option value="check">Chèque</option>
                                <option value="transfer">Virement</option>
                            </select>
                        </div>
                        
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Notes</label>
                            <input type="text" name="notes" class="form-control" placeholder="Infos chèque/virement...">
                        </div>
                        
                        <div class="col-12 mt-4 text-end">
                            <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i> Valider le paiement</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
