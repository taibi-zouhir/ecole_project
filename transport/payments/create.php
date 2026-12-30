<?php
// transport/payments/create.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();
$studentId = (int)($_GET['student_id'] ?? 0);

$stmt = $db->prepare("
    SELECT s.first_name, s.last_name, s.matricule, st.id as st_id, st.monthly_fee, l.name as line_name
    FROM students s
    JOIN student_transport st ON st.student_id = s.id
    LEFT JOIN transport_lines l ON st.transport_line_id = l.id
    WHERE s.id = :id AND st.status = 'active' AND st.uses_transport = 1
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash("Étudiant introuvable ou non inscrit au transport.", "danger");
    redirect('/transport/payments/index.php');
}

// Get or auto-sync all 10 months of the academic year
$schedules = getTransportSchedule($studentId);

// Calculate totals
$totalExpected = 0;
$totalPaid = 0;
foreach ($schedules as $sc) {
    $totalExpected += (float)$sc['expected_amount'];
    $totalPaid += (float)$sc['paid_amount'];
}
$totalRemaining = max(0, $totalExpected - $totalPaid);

$userRole = $_SESSION['admin_role'] ?? 'administratif';
$isSuperAdmin = ($userRole === 'superadmin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'payment';

    if ($action === 'reset_month') {
        if (!$isSuperAdmin) {
            setFlash("Accès refusé : Seul un administrateur principal (superadmin) peut annuler ou modifier un paiement de transport.", "danger");
            redirect('/transport/payments/create.php?student_id=' . $studentId);
        }

        $mid = (int)($_POST['month_id'] ?? 0);
        if ($mid > 0) {
            try {
                $stmtReset = $db->prepare("UPDATE transport_payments SET paid_amount = 0, status = 'unpaid', payment_date = NULL, receipt_no = NULL, notes = NULL WHERE id = :id AND student_id = :sid");
                $stmtReset->execute([':id' => $mid, ':sid' => $studentId]);
                logActivity('update', 'transport_payments', "Réinitialisation du paiement transport ID {$mid} pour l'élève #{$studentId}");
                setFlash("Paiement du mois réinitialisé avec succès.", "success");
            } catch (Exception $e) {
                setFlash("Erreur lors de la réinitialisation : " . $e->getMessage(), "danger");
            }
            redirect('/transport/payments/create.php?student_id=' . $studentId);
        }
    } else {
        $monthIdsStr = $_POST['months'] ?? '';
        $paymentMode = $_POST['payment_mode'] ?? 'cash';
        $notes = trim($_POST['notes'] ?? '');
        $amountReceived = (float)($_POST['amount'] ?? 0);
        
        $monthIds = array_filter(array_map('intval', explode(',', $monthIdsStr)));
        
        if (!empty($monthIds) && $amountReceived > 0) {
            $receiptNo = generateGenericReceiptNo('TRN');
            $paymentDate = date('Y-m-d');
            
            try {
                $db->beginTransaction();
                $stmtUp = $db->prepare("UPDATE transport_payments SET paid_amount = :paid, status = :st, payment_date = :pd, receipt_no = :rec, payment_mode = :pm, notes = :notes WHERE id = :id");
                $stmtSelect = $db->prepare("SELECT expected_amount, paid_amount FROM transport_payments WHERE id = :id");
                
                $remaining = $amountReceived;
                foreach ($monthIds as $mid) {
                    if ($remaining <= 0) break;
                    
                    $stmtSelect->execute([':id' => $mid]);
                    $tp = $stmtSelect->fetch();
                    
                    if ($tp) {
                        $expected = (float)$tp['expected_amount'];
                        $currentPaid = (float)$tp['paid_amount'];
                        $due = max(0, $expected - $currentPaid);
                        
                        if ($due > 0) {
                            $payForThis = min($remaining, $due);
                            $newPaid = $currentPaid + $payForThis;
                            $status = ($newPaid >= $expected) ? 'paid' : 'partial';
                            
                            $stmtUp->execute([
                                ':paid' => $newPaid,
                                ':st' => $status,
                                ':pd' => $paymentDate,
                                ':rec' => $receiptNo,
                                ':pm' => $paymentMode,
                                ':notes' => $notes,
                                ':id' => $mid
                            ]);
                            
                            $remaining -= $payForThis;
                        }
                    }
                }
                $db->commit();
                logActivity('create', 'transport_payments', "Paiement transport de {$amountReceived} DH enregistré (Reçu: {$receiptNo}) pour l'élève #{$studentId}");
                setFlash("Paiement transport enregistré avec succès. Reçu N° : " . $receiptNo, "success");
                redirect('/transport/payments/create.php?student_id=' . $studentId);
            } catch(Exception $e) {
                $db->rollBack();
                setFlash("Erreur lors de l'enregistrement : " . $e->getMessage(), "danger");
            }
        } else {
            setFlash("Veuillez sélectionner au moins un mois et fournir un montant valide.", "danger");
        }
    }
}
$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-bus-front text-primary me-2"></i>Règlement Transport Mensuel</h3>
            <p class="text-muted mb-0">
                Élève : <strong><?= sanitize($student['first_name'] . ' ' . $student['last_name']) ?></strong> 
                (Matricule: <code><?= sanitize($student['matricule']) ?></code>) — Ligne : <span class="badge bg-primary-subtle text-primary"><?= sanitize($student['line_name']) ?></span>
                — Tarif : <strong><?= formatMoney($student['monthly_fee']) ?> / mois</strong>
            </p>
        </div>
        <a href="/transport/payments/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour aux Paiements</a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-3">
                        <i class="bi bi-calendar-check fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Prévu (10 Mois)</small>
                        <span class="fw-bold fs-5 text-dark"><?= formatMoney($totalExpected) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 p-3">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Total Encaissé</small>
                        <span class="fw-bold fs-5 text-success"><?= formatMoney($totalPaid) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-saas border-0 shadow-sm p-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-3">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                    <div>
                        <small class="text-muted d-block">Reste à Payer</small>
                        <span class="fw-bold fs-5 text-danger"><?= formatMoney($totalRemaining) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Formulaire Paiement Groupé / Individuel -->
        <div class="col-lg-5">
            <div class="card card-saas p-4 mb-4 shadow-sm" id="payment-form-card" style="display: none;">
                <h5 class="fw-bold mb-3 text-success"><i class="bi bi-cash-coin me-2"></i>Enregistrer le Règlement</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="payment">
                    <input type="hidden" name="months" id="selected_months_input">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Mois sélectionnés</label>
                        <div id="selected_months_display" class="form-control p-2" style="background: #f8f9fa; min-height: 42px;"></div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Montant à Payer (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold"><?= CURRENCY ?></span>
                            <input type="number" step="0.01" name="amount" id="total_amount_input" class="form-control fw-bold text-success fs-5" required>
                        </div>
                        <small class="text-muted d-block mt-1" id="amount-hint"></small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Mode de Paiement <span class="text-danger">*</span></label>
                        <select name="payment_mode" class="form-select" required>
                            <option value="cash">Espèces</option>
                            <option value="card">Carte Bancaire</option>
                            <option value="check">Chèque</option>
                            <option value="transfer">Virement Bancaire</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-uppercase text-muted">Notes / Observation</label>
                        <input type="text" name="notes" class="form-control" placeholder="Ex: Référence chèque, remarque...">
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-bold shadow-sm">
                        <i class="bi bi-check-circle me-1"></i> Valider et générer le reçu
                    </button>
                </form>
            </div>

            <div class="card card-saas p-4 text-center shadow-sm" id="help-card">
                <div class="py-4">
                    <div class="avatar-lg bg-primary-subtle text-primary rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width:64px;height:64px;">
                        <i class="bi bi-hand-index-thumb fs-2"></i>
                    </div>
                    <h5 class="fw-bold">Sélectionnez les mois à régler</h5>
                    <p class="text-muted small mb-0">Cochez un ou plusieurs mois dans le tableau ci-contre, ou cliquez sur <strong>"Payer"</strong> pour effectuer un règlement direct.</p>
                </div>
            </div>
        </div>

        <!-- Table des 10 mois de l'année scolaire -->
        <div class="col-lg-7">
            <div class="card card-saas p-4 shadow-sm">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-calendar-range text-primary me-2"></i>Échéancier Mensuel (Année Scolaire)</h5>
                    <span class="badge bg-light text-dark border">10 Mois Scolaires</span>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th style="width:36px;">
                                    <input type="checkbox" id="check-all" class="form-check-input" title="Tout sélectionner">
                                </th>
                                <th>Mois</th>
                                <th>Montant Dû</th>
                                <th>Payé</th>
                                <th>Reste</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $sc): ?>
                                <?php
                                    $isPaid = ($sc['status'] === 'paid');
                                    $isPartial = ($sc['status'] === 'partial');
                                    $remaining = max(0, $sc['expected_amount'] - $sc['paid_amount']);
                                    $rowClass = $isPaid ? 'table-row-paid' : ($isPartial ? 'table-row-partial' : '');
                                ?>
                                <tr class="<?= $rowClass ?>">
                                    <td>
                                        <?php if (!$isPaid): ?>
                                        <input type="checkbox" class="form-check-input month-check"
                                            data-id="<?= sanitize($sc['id']) ?>"
                                            data-month="<?= sanitize($sc['month_name']) ?>"
                                            data-amount="<?= $remaining ?>"
                                            value="<?= $sc['id'] ?>">
                                        <?php else: ?>
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-dark d-block"><?= sanitize($sc['month_name']) ?></span>
                                        <small class="text-muted"><?= sanitize($sc['month_year']) ?></small>
                                    </td>
                                    <td class="fw-semibold text-dark"><?= formatMoney($sc['expected_amount']) ?></td>
                                    <td class="fw-semibold text-success"><?= formatMoney($sc['paid_amount']) ?></td>
                                    <td class="fw-bold <?= $remaining > 0 ? 'text-danger' : 'text-success' ?>"><?= formatMoney($remaining) ?></td>
                                    <td>
                                        <?php if ($isPaid): ?>
                                            <span class="badge bg-success"><i class="bi bi-check me-1"></i>Payé</span>
                                        <?php elseif ($isPartial): ?>
                                            <span class="badge bg-warning text-dark"><i class="bi bi-clock me-1"></i>Partiel</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger"><i class="bi bi-x me-1"></i>Non Payé</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1">
                                            <?php if (!$isPaid): ?>
                                                <button type="button" class="btn btn-sm btn-success btn-pay-single" 
                                                        data-id="<?= $sc['id'] ?>" 
                                                        data-month="<?= sanitize($sc['month_name']) ?>" 
                                                        data-amount="<?= $remaining ?>" 
                                                        title="Payer ce mois">
                                                    <i class="bi bi-cash me-1"></i>Payer
                                                </button>
                                            <?php endif; ?>
                                            
                                            <?php if ($isPaid || $isPartial): ?>
                                                <!-- Form pour imprimer le reçu -->
                                                <form method="POST" action="/payments/generate_unified_receipt.php" target="_blank" class="d-inline">
                                                    <input type="hidden" name="student_id" value="<?= $studentId ?>">
                                                    <input type="hidden" name="transport_ids" value="<?= $sc['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-primary" title="Imprimer le reçu (<?= sanitize($sc['receipt_no']) ?>)">
                                                        <i class="bi bi-printer"></i>
                                                    </button>
                                                </form>

                                                <?php if ($isSuperAdmin): ?>
                                                    <!-- Form pour réinitialiser le paiement (Superadmin uniquement) -->
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Voulez-vous vraiment annuler/réinitialiser le paiement du mois de <?= sanitize($sc['month_name']) ?> ?');">
                                                        <input type="hidden" name="action" value="reset_month">
                                                        <input type="hidden" name="month_id" value="<?= $sc['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Annuler le règlement">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<style>
.table-row-paid { background-color: rgba(25, 135, 84, 0.05); }
.table-row-partial { background-color: rgba(255, 193, 7, 0.08); }
.month-check { cursor: pointer; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const checkAll    = document.getElementById('check-all');
    const formCard    = document.getElementById('payment-form-card');
    const helpCard    = document.getElementById('help-card');
    const monthsInput = document.getElementById('selected_months_input');
    const monthsDisp  = document.getElementById('selected_months_display');
    const totalInput  = document.getElementById('total_amount_input');
    const amountHint  = document.getElementById('amount-hint');

    let expectedTotal = 0;

    function updateUI() {
        const checked = document.querySelectorAll('.month-check:checked');
        const count   = checked.length;
        
        if (count > 0) {
            formCard.style.display = 'block';
            helpCard.style.display = 'none';
            
            const ids = [];
            const names = [];
            expectedTotal = 0;
            
            checked.forEach(c => {
                ids.push(c.dataset.id);
                names.push(c.dataset.month);
                expectedTotal += parseFloat(c.dataset.amount || 0);
            });
            
            monthsInput.value = ids.join(',');
            monthsDisp.innerHTML = names.map(n => `<span class="badge bg-primary me-1 mb-1 fs-6">${n}</span>`).join('');
            totalInput.value = expectedTotal.toFixed(2);
            amountHint.innerHTML = `Montant total dû pour les mois sélectionnés : <strong>${expectedTotal.toFixed(2)} <?= CURRENCY ?></strong>`;
        } else {
            formCard.style.display = 'none';
            helpCard.style.display = 'block';
        }

        const all = document.querySelectorAll('.month-check');
        checkAll.checked = all.length > 0 && count === all.length;
        checkAll.indeterminate = count > 0 && count < all.length;
    }

    if (checkAll) {
        checkAll.addEventListener('change', function() {
            document.querySelectorAll('.month-check').forEach(c => c.checked = this.checked);
            updateUI();
        });
    }

    document.querySelectorAll('.month-check').forEach(c => {
        c.addEventListener('change', updateUI);
    });

    document.querySelectorAll('.btn-pay-single').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            document.querySelectorAll('.month-check').forEach(c => {
                c.checked = (c.dataset.id === id);
            });
            updateUI();
            formCard.scrollIntoView({ behavior: 'smooth' });
        });
    });

    if (totalInput) {
        totalInput.addEventListener('input', function() {
            const val = parseFloat(this.value) || 0;
            if (val < expectedTotal) {
                amountHint.innerHTML = `Total dû : <strong>${expectedTotal.toFixed(2)} <?= CURRENCY ?></strong> <span class="text-warning ms-2">• Paiement partiel</span>`;
            } else if (val > expectedTotal) {
                amountHint.innerHTML = `Total dû : <strong>${expectedTotal.toFixed(2)} <?= CURRENCY ?></strong> <span class="text-danger ms-2">⚠ Le montant dépasse le total dû</span>`;
            } else {
                amountHint.innerHTML = `Total dû : <strong>${expectedTotal.toFixed(2)} <?= CURRENCY ?></strong>`;
            }
        });
    }

    updateUI();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

