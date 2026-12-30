<?php
// registration/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// Fetch students
$stmtSt = $db->query("
    SELECT s.id, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.status = 'active'
    ORDER BY s.first_name, s.last_name
");
$students = $stmtSt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)$_POST['student_id'];
    $academicYear = $_POST['academic_year'];
    $feeAmount = (float)$_POST['fee_amount'];
    $discount = (float)$_POST['discount'];
    $notes = trim($_POST['notes']);

    $finalAmount = max(0, $feeAmount - $discount);

    // Check if registration fee already exists for this student and year
    $stmtCheck = $db->prepare("SELECT id FROM registration_fees WHERE student_id = :sid AND academic_year = :ay");
    $stmtCheck->execute([':sid' => $studentId, ':ay' => $academicYear]);
    if ($stmtCheck->fetch()) {
        setFlash("Cet étudiant a déjà des frais d'inscription pour l'année scolaire sélectionnée.", "danger");
    } else {
        $stmtIns = $db->prepare("
            INSERT INTO registration_fees (student_id, academic_year, fee_amount, discount, final_amount, status, notes)
            VALUES (:sid, :ay, :fee, :disc, :fin, 'unpaid', :notes)
        ");
        if ($stmtIns->execute([
            ':sid' => $studentId,
            ':ay' => $academicYear,
            ':fee' => $feeAmount,
            ':disc' => $discount,
            ':fin' => $finalAmount,
            ':notes' => $notes
        ])) {
            setFlash("Frais d'inscription créés avec succès.", "success");
            redirect('/registration/index.php');
        } else {
            setFlash("Erreur lors de la création des frais d'inscription.", "danger");
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Nouveaux Frais d'inscription</h3>
            <p class="text-muted mb-0">Définir les frais d'inscription pour un étudiant.</p>
        </div>
        <a href="/registration/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label fw-bold">Étudiant <span class="text-danger">*</span></label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Sélectionner un étudiant --</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= sanitize($s['first_name'] . ' ' . $s['last_name']) ?> 
                                (<?= sanitize($s['matricule']) ?>) - <?= sanitize($s['class_name'] ?? 'Aucune classe') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Année Scolaire <span class="text-danger">*</span></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize(ACADEMIC_YEAR) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Frais de base (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="fee_amount" id="fee_amount" class="form-control" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Remise (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="discount" id="discount" class="form-control" value="0">
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Montant Final (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" id="final_amount" class="form-control" readonly style="background-color: #f8f9fa; font-weight: bold;">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Notes / Remarques</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Enregistrer</button>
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
