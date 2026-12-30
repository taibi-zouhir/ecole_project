<?php
// payments/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$selectedStudentId = (int)($_GET['student_id'] ?? 0);

// Fetch enrolled students
$stmtStudents = $db->query("
    SELECT s.id, s.matricule, s.first_name, s.last_name, e.id as enrollment_id, e.final_amount, e.formation
    FROM students s
    JOIN enrollments e ON s.id = e.student_id
    ORDER BY s.first_name ASC
");
$students = $stmtStudents->fetchAll();

$autoReceiptNo = generateReceiptNumber();
$errors = [];

// Pre-fill from month selection on finance page
$preMonths = trim($_GET['months'] ?? '');
$preAmount = (float)($_GET['amount'] ?? 0);

// Get schedules for the selected student (for dropdown months)
$studentSchedules = [];
if ($selectedStudentId > 0) {
    $stmtEnr = $db->prepare("SELECT id FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
    $stmtEnr->execute([':sid' => $selectedStudentId]);
    $enrId = $stmtEnr->fetchColumn();
    if ($enrId) {
        $studentSchedules = getPaymentSchedule($enrId);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $receiptNo = trim($_POST['receipt_no'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentDate = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $selectedMonths = $_POST['selected_months'] ?? [];
    $monthCovered = implode(', ', $selectedMonths);
    $paymentMode = trim($_POST['payment_mode'] ?? 'cash');
    $notes = trim($_POST['notes'] ?? '');

    if ($studentId <= 0 || $amount <= 0) {
        $errors[] = "L'étudiant et le montant du versement sont obligatoires.";
    }

    if (empty($selectedMonths)) {
        $errors[] = "Veuillez sélectionner au moins un mois de paiement.";
    }

    // Check for duplicate payment: verify that the selected months are not already fully paid
    if (empty($errors) && !empty($selectedMonths)) {
        $stmtEnr = $db->prepare("SELECT id FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
        $stmtEnr->execute([':sid' => $studentId]);
        $enrollmentId = $stmtEnr->fetchColumn();
        
        if ($enrollmentId) {
            foreach ($selectedMonths as $m) {
                $stmtCheck = $db->prepare("SELECT status FROM payment_schedules WHERE enrollment_id = :eid AND month_name = :m LIMIT 1");
                $stmtCheck->execute([':eid' => $enrollmentId, ':m' => $m]);
                $schedStatus = $stmtCheck->fetchColumn();
                if ($schedStatus === 'paid') {
                    $errors[] = "Le mois \"" . getMonthLabel($m) . "\" est déjà entièrement payé.";
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            // Get student active enrollment
            $stmtEnr = $db->prepare("SELECT id FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
            $stmtEnr->execute([':sid' => $studentId]);
            $enrollmentId = $stmtEnr->fetchColumn();

            if (!$enrollmentId) {
                throw new Exception("Cet étudiant n'a aucune inscription active.");
            }

            $stmtIns = $db->prepare("
                INSERT INTO payments (enrollment_id, student_id, receipt_no, amount, payment_date, month_covered, payment_mode, notes)
                VALUES (:eid, :sid, :rec, :amt, :pdate, :m, :pmode, :notes)
            ");
            $stmtIns->execute([
                ':eid' => $enrollmentId,
                ':sid' => $studentId,
                ':rec' => $receiptNo,
                ':amt' => $amount,
                ':pdate' => $paymentDate,
                ':m' => $monthCovered,
                ':pmode' => $paymentMode,
                ':notes' => $notes
            ]);

            $paymentId = $db->lastInsertId();

            // Sync payment schedules — targeted by month
            syncPaymentSchedule($enrollmentId, $selectedMonths, $amount);

            $db->commit();

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('create', 'payments', "Nouveau paiement de $amount DH (Reçu: $receiptNo) pour l'étudiant ID $studentId - Mois: $monthCovered");

            setFlash(__('msg_added'), 'success');
            redirect('/payments/receipt.php?id=' . $paymentId);

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}

// Build schedule data as JSON for JavaScript
$allStudentSchedules = [];
foreach ($students as $st) {
    $stmtEnr = $db->prepare("SELECT id FROM enrollments WHERE student_id = :sid ORDER BY id DESC LIMIT 1");
    $stmtEnr->execute([':sid' => $st['id']]);
    $enrId = $stmtEnr->fetchColumn();
    if ($enrId) {
        $scheds = getPaymentSchedule($enrId);
        $allStudentSchedules[$st['id']] = array_map(function($s) {
            return [
                'month_name' => $s['month_name'],
                'month_label' => $s['month_label'],
                'expected' => (float)$s['expected_amount'],
                'paid' => (float)$s['paid_amount'],
                'remaining' => max(0, (float)$s['expected_amount'] - (float)$s['paid_amount']),
                'status' => $s['status']
            ];
        }, $scheds);
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-cash-card text-success me-2"></i><?= __('add_payment') ?></h3>
            <p class="text-muted mb-0">Enregistrer un versement et générer le reçu officiel</p>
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
        <form method="POST" action="/payments/create.php" id="payment-form">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('receipt_no') ?> *</label>
                    <input type="text" name="receipt_no" class="form-control bg-light" value="<?= sanitize($autoReceiptNo) ?>" required readonly>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold"><?= __('students') ?> *</label>
                    <select name="student_id" id="student-select" class="form-select" required>
                        <option value="">-- Sélectionner l'étudiant concerné --</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= ($selectedStudentId == $st['id']) ? 'selected' : '' ?>>
                                <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?> (<?= sanitize($st['matricule']) ?>) - <?= sanitize($st['formation'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Month selection (dynamic checkboxes) -->
                <div class="col-12">
                    <label class="form-label fw-semibold"><i class="bi bi-calendar-month me-1"></i> Mois à payer *</label>
                    <div id="months-container" class="border rounded p-3 bg-light">
                        <div class="text-center text-muted py-2" id="months-placeholder">
                            <i class="bi bi-arrow-up-circle me-1"></i> Sélectionnez d'abord un étudiant pour voir les mois disponibles
                        </div>
                        <div id="months-list" class="row g-2" style="display:none;"></div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('paid_amount') ?> (<?= CURRENCY ?>) *</label>
                    <input type="number" step="0.01" name="amount" id="payment-amount" class="form-control fw-bold text-primary fs-5" 
                        placeholder="0.00" value="<?= $preAmount > 0 ? $preAmount : '' ?>" required>
                    <div class="form-text" id="amount-hint"></div>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('date') ?> *</label>
                    <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('payment_mode') ?></label>
                    <select name="payment_mode" class="form-select">
                        <option value="cash"><?= __('cash') ?></option>
                        <option value="transfer"><?= __('transfer') ?></option>
                        <option value="check"><?= __('check') ?></option>
                        <option value="card"><?= __('card') ?></option>
                        <option value="other"><?= __('other') ?></option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('note') ?></label>
                    <input type="text" name="notes" class="form-control" placeholder="Remarque ou n° de virement/chèque">
                </div>
            </div>

            <!-- Summary before submission -->
            <div id="payment-summary" class="alert alert-info border-0 bg-primary bg-opacity-10 mb-4" style="display:none;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <strong><i class="bi bi-receipt me-1"></i> Résumé du paiement :</strong>
                        <span id="summary-months" class="ms-2"></span>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-primary fs-6 px-3 py-2" id="summary-total">0,00 <?= CURRENCY ?></span>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/payments/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-success px-4" id="btn-submit" disabled>
                    <i class="bi bi-printer me-1"></i> Enregistrer & Imprimer Reçu
                </button>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const studentSelect = document.getElementById('student-select');
    const monthsContainer = document.getElementById('months-list');
    const monthsPlaceholder = document.getElementById('months-placeholder');
    const amountInput = document.getElementById('payment-amount');
    const amountHint = document.getElementById('amount-hint');
    const summaryDiv = document.getElementById('payment-summary');
    const summaryMonths = document.getElementById('summary-months');
    const summaryTotal = document.getElementById('summary-total');
    const btnSubmit = document.getElementById('btn-submit');

    const allSchedules = <?= json_encode($allStudentSchedules) ?>;
    
    // Pre-selected months from finance page
    const preSelectedMonths = <?= json_encode($preMonths ? array_map('trim', explode(',', $preMonths)) : []) ?>;

    function updateMonths() {
        const studentId = studentSelect.value;
        monthsContainer.innerHTML = '';
        
        if (!studentId || !allSchedules[studentId]) {
            monthsContainer.style.display = 'none';
            monthsPlaceholder.style.display = 'block';
            updateSummary();
            return;
        }

        monthsPlaceholder.style.display = 'none';
        monthsContainer.style.display = 'flex';

        const schedules = allSchedules[studentId];
        schedules.forEach(sched => {
            const col = document.createElement('div');
            col.className = 'col-6 col-md-4 col-lg-3';
            
            const isPaid = sched.status === 'paid';
            const isPartial = sched.status === 'partial';
            const remaining = sched.remaining;
            
            let badgeClass = '';
            let badgeText = '';
            let icon = '';
            let showBadge = false;
            
            if (isPaid) {
                badgeClass = 'bg-success';
                badgeText = 'Payé';
                icon = '<i class="bi bi-check-circle-fill text-success me-2"></i>';
                showBadge = true;
            } else if (isPartial) {
                badgeClass = 'bg-warning text-dark';
                badgeText = 'Reste ' + remaining.toFixed(2) + ' <?= CURRENCY ?>';
                showBadge = true;
            }

            const isPreSelected = preSelectedMonths.includes(sched.month_name);
            
            col.innerHTML = `
                <div class="form-check border rounded p-2 h-100 ${isPaid ? 'bg-success bg-opacity-10' : 'bg-white'}" style="cursor:${isPaid ? 'default' : 'pointer'}">
                    <div class="d-flex align-items-center">
                        ${isPaid ? icon : `<input class="form-check-input month-cb" type="checkbox" name="selected_months[]" 
                            value="${sched.month_name}" data-remaining="${remaining}" data-label="${sched.month_label}"
                            id="month-${sched.month_name}" ${isPreSelected ? 'checked' : ''}>`}
                        <label class="form-check-label fw-semibold ms-2 w-100" for="month-${sched.month_name}" style="cursor:${isPaid ? 'default' : 'pointer'}">
                            <div>${sched.month_label}</div>
                            ${showBadge ? `<span class="badge ${badgeClass} mt-1" style="font-size:0.7rem;">${badgeText}</span>` : ''}
                        </label>
                    </div>
                </div>
            `;
            
            monthsContainer.appendChild(col);
        });

        // Add event listeners to new checkboxes
        document.querySelectorAll('.month-cb').forEach(cb => {
            cb.addEventListener('change', updateSummary);
        });

        updateSummary();
    }

    function updateSummary() {
        const checked = document.querySelectorAll('.month-cb:checked');
        if (checked.length === 0) {
            summaryDiv.style.display = 'none';
            btnSubmit.disabled = true;
            amountHint.textContent = '';
            return;
        }

        let totalRemaining = 0;
        let monthLabels = [];
        checked.forEach(cb => {
            totalRemaining += parseFloat(cb.dataset.remaining);
            monthLabels.push(cb.dataset.label);
        });

        // Auto-fill amount with total remaining
        if (!amountInput.value || parseFloat(amountInput.value) === 0) {
            amountInput.value = totalRemaining.toFixed(2);
        }

        const enteredAmount = parseFloat(amountInput.value) || 0;
        amountHint.innerHTML = '';

        summaryMonths.innerHTML = monthLabels.map(l => `<span class="badge bg-primary bg-opacity-25 text-primary me-1">${l}</span>`).join('');
        summaryTotal.textContent = (enteredAmount || totalRemaining).toFixed(2) + ' <?= CURRENCY ?>';
        summaryDiv.style.display = 'block';
        btnSubmit.disabled = false;
    }

    studentSelect.addEventListener('change', function() {
        amountInput.value = '';
        updateMonths();
    });

    amountInput.addEventListener('input', updateSummary);

    // Initialize if student pre-selected
    if (studentSelect.value) {
        updateMonths();
    }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
