<?php
// insurance/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$errors = [];

// Fetch all active students with their class info
$stmtStudents = $db->query("
    SELECT s.id, s.matricule, s.first_name, s.last_name, c.name as class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.status = 'active'
    ORDER BY s.first_name ASC, s.last_name ASC
");
$students = $stmtStudents->fetchAll();

// Fetch current academic year from settings
$stmtSettings = $db->query("SELECT academic_year FROM settings LIMIT 1");
$currentYear = $stmtSettings->fetchColumn() ?: date('Y') . '-' . (date('Y') + 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId      = (int)($_POST['student_id'] ?? 0);
    $academicYear   = trim($_POST['academic_year'] ?? $currentYear);
    $insAmount      = (float)($_POST['insurance_amount'] ?? 0);
    $paidAmount     = (float)($_POST['paid_amount'] ?? 0);
    $paymentDate    = trim($_POST['payment_date'] ?? '');
    $paymentMode    = trim($_POST['payment_mode'] ?? 'cash');
    $receiptNo      = trim($_POST['receipt_no'] ?? '');
    $notes          = trim($_POST['notes'] ?? '');
    $isValid        = isset($_POST['is_valid']) ? 1 : 0;

    // Auto-compute status
    if ($paidAmount <= 0) {
        $status = 'unpaid';
    } elseif ($paidAmount >= $insAmount) {
        $status = 'paid';
    } else {
        $status = 'partial';
    }

    if ($studentId <= 0) $errors[] = "Veuillez sélectionner un élève.";
    if ($insAmount <= 0) $errors[] = "Le montant de l'assurance est obligatoire.";
    if ($paidAmount > $insAmount) $errors[] = "Le montant payé ne peut pas dépasser le montant de l'assurance.";

    // Check for duplicate
    if (empty($errors)) {
        $stmtDup = $db->prepare("SELECT id FROM insurance_payments WHERE student_id = :sid AND academic_year = :yr");
        $stmtDup->execute([':sid' => $studentId, ':yr' => $academicYear]);
        if ($stmtDup->fetch()) {
            $errors[] = "Un enregistrement d'assurance existe déjà pour cet élève pour l'année scolaire $academicYear. Veuillez le modifier.";
        }
    }

    if (empty($errors)) {
        try {
            $stmtIns = $db->prepare("
                INSERT INTO insurance_payments (student_id, academic_year, insurance_amount, paid_amount, payment_date, status, payment_mode, receipt_no, notes, is_valid)
                VALUES (:sid, :yr, :ins, :paid, :pdate, :status, :pmode, :rec, :notes, :valid)
            ");
            $stmtIns->execute([
                ':sid'    => $studentId,
                ':yr'     => $academicYear,
                ':ins'    => $insAmount,
                ':paid'   => $paidAmount,
                ':pdate'  => $paymentDate ?: null,
                ':status' => $status,
                ':pmode'  => $paymentMode,
                ':rec'    => $receiptNo,
                ':notes'  => $notes,
                ':valid'  => $isValid,
            ]);
            setFlash("Assurance enregistrée avec succès.", 'success');
            redirect('/insurance/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-shield-check text-primary me-2"></i>Enregistrer une Assurance Scolaire</h3>
            <p class="text-muted mb-0">Saisir les informations de paiement de l'assurance scolaire d'un élève</p>
        </div>
        <a href="/insurance/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card card-saas p-4">
        <form method="POST" action="/insurance/create.php" id="insuranceForm">

            <!-- Section 1 : Informations Élève -->
            <div class="mb-4">
                <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-person-circle me-2"></i>Informations Élève</h6>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="student_id" class="form-label fw-semibold">Élève <span class="text-danger">*</span></label>
                        <select name="student_id" id="student_id" class="form-select" required onchange="fetchStudentClass(this.value)">
                            <option value="">-- Sélectionner un élève --</option>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= $st['id'] ?>"
                                    data-class="<?= sanitize($st['class_name'] ?? 'Non assigné') ?>"
                                    <?= (isset($_POST['student_id']) && $_POST['student_id'] == $st['id']) ? 'selected' : '' ?>>
                                    <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?> (<?= sanitize($st['matricule']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold">Classe / Groupe</label>
                        <input type="text" id="class_display" class="form-control bg-light" readonly placeholder="Sélectionner un élève...">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="academic_year" class="form-label fw-semibold">Année Scolaire <span class="text-danger">*</span></label>
                        <input type="text" name="academic_year" id="academic_year" class="form-control"
                            value="<?= sanitize($_POST['academic_year'] ?? $currentYear) ?>" placeholder="2025-2026" required>
                    </div>
                </div>
            </div>

            <!-- Section 2 : Détails du Paiement -->
            <div class="mb-4">
                <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-cash-coin me-2"></i>Détails du Paiement</h6>
                <div class="row g-3">
                    <div class="col-12 col-md-3">
                        <label for="insurance_amount" class="form-label fw-semibold">Montant de l'Assurance (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0" name="insurance_amount" id="insurance_amount" class="form-control"
                            placeholder="ex: 150" value="<?= sanitize($_POST['insurance_amount'] ?? '') ?>" required oninput="calcRest()">
                    </div>
                    <div class="col-12 col-md-3">
                        <label for="paid_amount" class="form-label fw-semibold">Montant Payé (<?= CURRENCY ?>)</label>
                        <input type="number" step="0.01" min="0" name="paid_amount" id="paid_amount" class="form-control"
                            placeholder="ex: 150" value="<?= sanitize($_POST['paid_amount'] ?? '0') ?>" oninput="calcRest()">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold">Reste à Payer (<?= CURRENCY ?>)</label>
                        <input type="text" id="reste_display" class="form-control bg-light fw-bold text-danger" readonly value="0.00">
                    </div>
                    <div class="col-12 col-md-3">
                        <label class="form-label fw-semibold">Statut</label>
                        <input type="text" id="status_display" class="form-control bg-light fw-semibold" readonly value="Non payée">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="payment_date" class="form-label fw-semibold">Date de Paiement</label>
                        <input type="date" name="payment_date" id="payment_date" class="form-control"
                            value="<?= sanitize($_POST['payment_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="payment_mode" class="form-label fw-semibold">Mode de Paiement</label>
                        <select name="payment_mode" id="payment_mode" class="form-select">
                            <option value="cash"     <?= (($_POST['payment_mode'] ?? '') === 'cash')     ? 'selected' : '' ?>>💵 Espèces</option>
                            <option value="transfer" <?= (($_POST['payment_mode'] ?? '') === 'transfer') ? 'selected' : '' ?>>🏦 Virement</option>
                            <option value="check"    <?= (($_POST['payment_mode'] ?? '') === 'check')    ? 'selected' : '' ?>>📋 Chèque</option>
                            <option value="other"    <?= (($_POST['payment_mode'] ?? '') === 'other')    ? 'selected' : '' ?>>🔄 Autre</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="receipt_no" class="form-label fw-semibold">Référence du Paiement</label>
                        <input type="text" name="receipt_no" id="receipt_no" class="form-control"
                            placeholder="N° reçu / virement / chèque"
                            value="<?= sanitize($_POST['receipt_no'] ?? '') ?>">
                    </div>
                </div>
            </div>

            <!-- Section 3 : Validité & Remarques -->
            <div class="mb-4">
                <h6 class="fw-bold text-primary border-bottom pb-2 mb-3"><i class="bi bi-clipboard-check me-2"></i>Validité & Remarques</h6>
                <div class="row g-3">
                    <div class="col-12 col-md-8">
                        <label for="notes" class="form-label fw-semibold">Remarque</label>
                        <textarea name="notes" id="notes" class="form-control" rows="3"
                            placeholder="Remarques ou informations supplémentaires..."><?= sanitize($_POST['notes'] ?? '') ?></textarea>
                    </div>
                    <div class="col-12 col-md-4 d-flex align-items-center">
                        <div class="card w-100 border-2 p-3" id="validityCard" style="border-color: #dee2e6;">
                            <div class="form-check form-switch d-flex align-items-center gap-3">
                                <input class="form-check-input" type="checkbox" name="is_valid" id="is_valid"
                                    style="width: 3rem; height: 1.5rem; cursor: pointer;"
                                    <?= (isset($_POST['is_valid'])) ? 'checked' : '' ?>
                                    onchange="toggleValidity(this)">
                                <div>
                                    <label class="form-check-label fw-bold fs-6" for="is_valid" id="validityLabel">
                                        <i class="bi bi-shield-x me-1 text-danger" id="validityIcon"></i>
                                        <span id="validityText">Assurance Non Valide</span>
                                    </label>
                                    <p class="text-muted mb-0 small">Cocher si l'assurance est confirmée valide</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                <a href="/insurance/index.php" class="btn btn-light border">Annuler</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-shield-check me-1"></i> Enregistrer l'Assurance
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function fetchStudentClass(studentId) {
    const select = document.getElementById('student_id');
    const option = select.options[select.selectedIndex];
    const className = option.getAttribute('data-class') || 'Non assigné';
    document.getElementById('class_display').value = className;
}

function calcRest() {
    const total = parseFloat(document.getElementById('insurance_amount').value) || 0;
    const paid  = parseFloat(document.getElementById('paid_amount').value) || 0;
    const rest  = Math.max(0, total - paid);

    document.getElementById('reste_display').value = rest.toFixed(2);

    const statusEl = document.getElementById('status_display');
    if (paid <= 0) {
        statusEl.value = 'Non payée';
        statusEl.className = 'form-control bg-light fw-semibold text-danger';
    } else if (paid >= total && total > 0) {
        statusEl.value = 'Payée';
        statusEl.className = 'form-control bg-light fw-semibold text-success';
    } else {
        statusEl.value = 'Partiellement payée';
        statusEl.className = 'form-control bg-light fw-semibold text-warning';
    }
}

function toggleValidity(el) {
    const card  = document.getElementById('validityCard');
    const icon  = document.getElementById('validityIcon');
    const text  = document.getElementById('validityText');
    if (el.checked) {
        card.style.borderColor = '#198754';
        icon.className = 'bi bi-shield-check me-1 text-success';
        text.textContent = 'Assurance Valide';
    } else {
        card.style.borderColor = '#dee2e6';
        icon.className = 'bi bi-shield-x me-1 text-danger';
        text.textContent = 'Assurance Non Valide';
    }
}

// Init on load if student already selected (on form error)
document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('student_id');
    if (sel.value) fetchStudentClass(sel.value);
    calcRest();
    const validEl = document.getElementById('is_valid');
    toggleValidity(validEl);
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
