<?php
// payments/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$paymentId = (int)($_GET['id'] ?? 0);

if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'superadmin') {
    setFlash("Accès refusé : vous n'avez pas l'autorisation de modifier un paiement.", "danger");
    redirect('/payments/index.php');
}

$stmt = $db->prepare("SELECT p.*, s.first_name, s.last_name, s.matricule FROM payments p JOIN students s ON p.student_id = s.id WHERE p.id = :id");
$stmt->execute([':id' => $paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    setFlash("Versement introuvable.", "danger");
    redirect('/payments/index.php');
}

// Get schedules for this student's enrollment
$schedules = getPaymentSchedule($payment['enrollment_id']);

// Parse currently covered months
$currentMonths = array_map('trim', explode(',', $payment['month_covered'] ?? ''));

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentDate = trim($_POST['payment_date'] ?? '');
    $selectedMonths = $_POST['selected_months'] ?? [];
    $monthCovered = implode(', ', $selectedMonths);
    $paymentMode = trim($_POST['payment_mode'] ?? 'cash');
    $notes = trim($_POST['notes'] ?? '');

    if ($amount <= 0) {
        $errors[] = "Le montant doit être supérieur à zéro.";
    }

    if (empty($selectedMonths)) {
        $errors[] = "Veuillez sélectionner au moins un mois.";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // First, undo the old payment from schedules
            // Reset schedules that were covered by the old payment
            $oldMonths = array_map('trim', explode(',', $payment['month_covered'] ?? ''));
            foreach ($oldMonths as $om) {
                if (empty($om)) continue;
                $stmtReset = $db->prepare("SELECT ps.* FROM payment_schedules ps WHERE ps.enrollment_id = :eid AND ps.month_name = :m LIMIT 1");
                $stmtReset->execute([':eid' => $payment['enrollment_id'], ':m' => $om]);
                $oldSched = $stmtReset->fetch();
                if ($oldSched) {
                    // Reduce the paid amount from this schedule
                    $oldExpected = (float)$oldSched['expected_amount'];
                    // We need to recalculate from all payments except the current one
                    $stmtOtherPayments = $db->prepare("
                        SELECT SUM(p.amount) FROM payments p 
                        WHERE p.enrollment_id = :eid AND p.id != :pid 
                        AND p.month_covered LIKE :m
                    ");
                    $stmtOtherPayments->execute([
                        ':eid' => $payment['enrollment_id'],
                        ':pid' => $paymentId,
                        ':m' => '%' . $om . '%'
                    ]);
                }
            }

            $stmtUpd = $db->prepare("
                UPDATE payments 
                SET amount = :amt, payment_date = :pdate, month_covered = :m, payment_mode = :pmode, notes = :n
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':amt' => $amount,
                ':pdate' => $paymentDate,
                ':m' => $monthCovered,
                ':pmode' => $paymentMode,
                ':n' => $notes,
                ':id' => $paymentId
            ]);

            // Full resync of payment schedules (sequential redistribution)
            syncPaymentSchedule($payment['enrollment_id']);

            $db->commit();

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('update', 'payments', "Modification du paiement #{$payment['receipt_no']} — Nouveau montant: $amount DH, Mois: $monthCovered");

            setFlash(__('msg_updated'), 'success');
            redirect('/payments/index.php');
        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-success me-2"></i>Modifier le Règlement</h3>
            <p class="text-muted mb-0">Reçu N° <strong><?= sanitize($payment['receipt_no']) ?></strong> pour <strong><?= sanitize($payment['first_name'] . ' ' . $payment['last_name']) ?></strong></p>
        </div>
        <a href="/payments/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/payments/edit.php?id=<?= $paymentId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('receipt_no') ?></label>
                    <input type="text" class="form-control bg-light" value="<?= sanitize($payment['receipt_no']) ?>" readonly>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('paid_amount') ?> (<?= CURRENCY ?>) *</label>
                    <input type="number" step="0.01" name="amount" id="edit-amount" class="form-control fw-bold text-primary" value="<?= sanitize($payment['amount']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('date') ?> *</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= sanitize($payment['payment_date']) ?>" required>
                </div>
                
                <!-- Month selection -->
                <div class="col-12">
                    <label class="form-label fw-semibold"><i class="bi bi-calendar-month me-1"></i> Mois concerné(s) *</label>
                    <div class="border rounded p-3 bg-light">
                        <div class="row g-2">
                            <?php foreach ($schedules as $sched): 
                                $isSelected = in_array($sched['month_name'], $currentMonths);
                                $remaining = max(0, (float)$sched['expected_amount'] - (float)$sched['paid_amount']);
                                $isPaid = $sched['status'] === 'paid' && !$isSelected;
                            ?>
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="form-check border rounded p-2 h-100 <?= $isPaid ? 'bg-success bg-opacity-10' : 'bg-white' ?>">
                                        <div class="d-flex align-items-center">
                                            <?php if ($isPaid): ?>
                                                <i class="bi bi-check-circle-fill text-success me-2"></i>
                                            <?php else: ?>
                                                <input class="form-check-input month-edit-cb" type="checkbox" name="selected_months[]" 
                                                    value="<?= $sched['month_name'] ?>" 
                                                    data-remaining="<?= $remaining ?>"
                                                    id="edit-month-<?= $sched['month_name'] ?>"
                                                    <?= $isSelected ? 'checked' : '' ?>>
                                            <?php endif; ?>
                                            <label class="form-check-label fw-semibold ms-2 w-100" for="edit-month-<?= $sched['month_name'] ?>" style="cursor:pointer;">
                                                <div><?= sanitize($sched['month_label']) ?></div>
                                                <?php if ($isPaid): ?>
                                                    <span class="badge bg-success mt-1" style="font-size:0.7rem;">Payé</span>
                                                <?php elseif ($sched['status'] === 'partial'): ?>
                                                    <span class="badge bg-warning text-dark mt-1" style="font-size:0.7rem;">Reste <?= formatMoney($remaining) ?></span>
                                                <?php endif; ?>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('payment_mode') ?></label>
                    <select name="payment_mode" class="form-select">
                        <option value="cash" <?= ($payment['payment_mode'] === 'cash') ? 'selected' : '' ?>><?= __('cash') ?></option>
                        <option value="transfer" <?= ($payment['payment_mode'] === 'transfer') ? 'selected' : '' ?>><?= __('transfer') ?></option>
                        <option value="check" <?= ($payment['payment_mode'] === 'check') ? 'selected' : '' ?>><?= __('check') ?></option>
                        <option value="card" <?= ($payment['payment_mode'] === 'card') ? 'selected' : '' ?>><?= __('card') ?></option>
                        <option value="other" <?= ($payment['payment_mode'] === 'other') ? 'selected' : '' ?>><?= __('other') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('note') ?></label>
                    <input type="text" name="notes" class="form-control" value="<?= sanitize($payment['notes'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/payments/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
