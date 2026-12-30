<?php
// registration/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'superadmin') {
    setFlash("Accès refusé : vous n'avez pas l'autorisation de modifier ces frais.", "danger");
    redirect('/registration/index.php');
}

$stmt = $db->prepare("
    SELECT r.*, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM registration_fees r
    JOIN students s ON r.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE r.id = :id
");
$stmt->execute([':id' => $id]);
$reg = $stmt->fetch();

if (!$reg) {
    setFlash("Frais d'inscription introuvables.", "danger");
    redirect('/registration/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $academicYear = $_POST['academic_year'];
    $feeAmount = (float)$_POST['fee_amount'];
    $discount = (float)$_POST['discount'];
    $notes = trim($_POST['notes']);

    $finalAmount = max(0, $feeAmount - $discount);
    
    // Prevent lowering final amount below already paid
    if ($finalAmount < $reg['paid_amount']) {
        setFlash("Le montant final ne peut pas être inférieur au montant déjà payé (" . formatMoney($reg['paid_amount']) . ").", "danger");
    } else {
        // Re-evaluate status
        if ($reg['paid_amount'] >= $finalAmount && $finalAmount > 0) {
            $status = 'paid';
        } elseif ($reg['paid_amount'] > 0) {
            $status = 'partial';
        } else {
            $status = 'unpaid';
        }

        $stmtUp = $db->prepare("
            UPDATE registration_fees 
            SET academic_year = :ay, fee_amount = :fee, discount = :disc, final_amount = :fin, status = :st, notes = :notes
            WHERE id = :id
        ");
        if ($stmtUp->execute([
            ':ay' => $academicYear,
            ':fee' => $feeAmount,
            ':disc' => $discount,
            ':fin' => $finalAmount,
            ':st' => $status,
            ':notes' => $notes,
            ':id' => $id
        ])) {
            setFlash("Frais d'inscription modifiés avec succès.", "success");
            redirect('/registration/index.php');
        } else {
            setFlash("Erreur lors de la modification des frais d'inscription.", "danger");
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Modifier Frais d'inscription</h3>
            <p class="text-muted mb-0">Étudiant : <?= sanitize($reg['first_name'] . ' ' . $reg['last_name']) ?> (<?= sanitize($reg['matricule']) ?>)</p>
        </div>
        <a href="/registration/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-12 mb-3">
                    <div class="alert alert-info py-2 mb-0">
                        <strong>Déjà payé :</strong> <?= formatMoney($reg['paid_amount']) ?>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Année Scolaire <span class="text-danger">*</span></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize($reg['academic_year']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Frais de base (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="fee_amount" id="fee_amount" class="form-control" value="<?= sanitize($reg['fee_amount']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Remise (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="discount" id="discount" class="form-control" value="<?= sanitize($reg['discount']) ?>">
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Montant Final (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" id="final_amount" class="form-control" value="<?= sanitize($reg['final_amount']) ?>" readonly style="background-color: #f8f9fa; font-weight: bold;">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Notes / Remarques</label>
                    <textarea name="notes" class="form-control" rows="2"><?= sanitize($reg['notes']) ?></textarea>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Enregistrer les modifications</button>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const feeInput = document.getElementById('fee_amount');
    const discountInput = document.getElementById('discount');
    const finalInput = document.getElementById('final_amount');

    function calculateFinal() {
        const fee = parseFloat(feeInput.value) || 0;
        const discount = parseFloat(discountInput.value) || 0;
        const final = Math.max(0, fee - discount);
        finalInput.value = final.toFixed(2);
    }

    feeInput.addEventListener('input', calculateFinal);
    discountInput.addEventListener('input', calculateFinal);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
