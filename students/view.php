<?php
// students/view.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$studentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT st.*, cl.name as class_name, cl.level as class_level, lv.name as level_name
    FROM students st
    LEFT JOIN classes cl ON st.class_id = cl.id
    LEFT JOIN levels lv ON st.level_id = lv.id
    WHERE st.id = :id
");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash("Étudiant introuvable.", "danger");
    redirect('/students/index.php');
}

// Financial Summary
$fin = getStudentFinancialSummary($studentId);

// Payment Schedule & History
$schedules = [];
$payments = [];
if ($fin['has_enrollment']) {
    $schedules = getPaymentSchedule($fin['enrollment_id']);
    
    $stmtPy = $db->prepare("SELECT * FROM payments WHERE enrollment_id = :eid ORDER BY id DESC");
    $stmtPy->execute([':eid' => $fin['enrollment_id']]);
    $payments = $stmtPy->fetchAll();
}

// Attendance Stats
$stmtAtt = $db->prepare("
    SELECT status, COUNT(*) as count 
    FROM attendance_students 
    WHERE student_id = :sid 
    GROUP BY status
");
$stmtAtt->execute([':sid' => $studentId]);
$attCountsRaw = $stmtAtt->fetchAll(PDO::FETCH_KEY_PAIR);

$attStats = [
    'present' => $attCountsRaw['present'] ?? 0,
    'absent' => $attCountsRaw['absent'] ?? 0,
    'late' => $attCountsRaw['late'] ?? 0,
    'justified' => $attCountsRaw['justified'] ?? 0
];

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1">
                <?= sanitize($student['first_name'] . ' ' . $student['last_name']) ?>
                <span class="badge bg-light text-dark border fs-6 ms-2"><?= sanitize($student['matricule']) ?></span>
            </h3>
            <p class="text-muted mb-0">Inscrit le <?= formatDate($student['registration_date']) ?> • Classe: <strong><?= sanitize($student['class_name'] ?? 'Non affecté') ?></strong></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/schedule/pdf_student.php?student_id=<?= $studentId ?>&action=preview" target="_blank" class="btn btn-outline-info" title="Aperçu Emploi du Temps">
                <i class="bi bi-eye me-1"></i> Emploi du Temps
            </a>
            <a href="/schedule/pdf_student.php?student_id=<?= $studentId ?>&action=download" class="btn btn-outline-danger" title="Télécharger PDF">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>
            <a href="/schedule/pdf_student.php?student_id=<?= $studentId ?>&action=print" target="_blank" class="btn btn-outline-dark" title="Imprimer Emploi du Temps">
                <i class="bi bi-printer"></i>
            </a>
            <?php if ($fin['has_enrollment']): ?>
                <a href="/payments/create.php?student_id=<?= $studentId ?>" class="btn btn-success shadow-sm"><i class="bi bi-cash-coin me-1"></i> <?= __('add_payment') ?></a>
            <?php endif; ?>
            <a href="/students/edit.php?id=<?= $studentId ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> <?= __('edit') ?></a>
            <?php if ($student['status'] === 'active'): ?>
                <a href="/includes/toggle_status.php?type=student&id=<?= $studentId ?>" class="btn btn-warning" title="Désactiver l'étudiant" onclick="return confirm('Voulez-vous désactiver cet étudiant ?');">
                    <i class="bi bi-person-slash me-1"></i> Désactiver
                </a>
            <?php else: ?>
                <a href="/includes/toggle_status.php?type=student&id=<?= $studentId ?>" class="btn btn-success" title="Activer l'étudiant">
                    <i class="bi bi-person-check me-1"></i> Activer
                </a>
            <?php endif; ?>
            <a href="/students/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
        </div>
    </div>

    <!-- Info Cards Row -->
    <div class="row g-4 mb-4">
        <!-- Personal Profile Card -->
        <div class="col-12 col-lg-5">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="bi bi-person-lines-fill me-2"></i><?= __('student_details') ?></h5>
                <table class="table table-borderless align-middle mb-0">
                    <tr>
                        <td class="text-muted" style="width: 140px;"><?= __('full_name') ?>:</td>
                        <td class="fw-bold"><?= sanitize($student['first_name'] . ' ' . $student['last_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('cin') ?>:</td>
                        <td><?= sanitize($student['cin'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('gender') ?>:</td>
                        <td><?= __($student['gender']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('dob') ?>:</td>
                        <td><?= formatDate($student['dob']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('phone') ?>:</td>
                        <td><?= sanitize($student['phone'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('email') ?>:</td>
                        <td><?= sanitize($student['email'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('address') ?>:</td>
                        <td><?= sanitize($student['address'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('assigned_class') ?>:</td>
                        <td><span class="badge bg-info bg-opacity-10 text-info fw-bold"><?= sanitize($student['class_name'] ?? 'Non affecté') ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Niveau:</td>
                        <td><span class="fw-bold"><?= sanitize($student['level_name'] ?? 'Non défini') ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('status') ?>:</td>
                        <td>
                            <?php
                            $statusBadge = [
                                'active' => 'bg-success',
                                'inactive' => 'bg-secondary',
                                'graduated' => 'bg-primary',
                                'dropped' => 'bg-danger'
                            ];
                            $bg = $statusBadge[$student['status']] ?? 'bg-secondary';
                            ?>
                            <span class="badge <?= $bg ?>"><?= __($student['status']) ?></span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Financial Overview Card -->
        <div class="col-12 col-lg-7">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-success mb-3 border-bottom pb-2"><i class="bi bi-wallet2 me-2"></i><?= __('student_finance_card') ?></h5>
                
                <?php if (!$fin['has_enrollment']): ?>
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-exclamation-circle display-4"></i>
                        <p class="mt-2">Aucune inscription enregistrée pour cet étudiant.</p>
                        <a href="/enrollments/create.php?student_id=<?= $studentId ?>" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Créer une inscription</a>
                    </div>
                <?php else: ?>
                    <div class="row g-3 text-center mb-3">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3">
                                <small class="text-muted d-block"><?= __('final_amount') ?></small>
                                <strong class="fs-5 text-dark"><?= formatMoney($fin['final_amount']) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-success bg-opacity-10 rounded-3">
                                <small class="text-success d-block"><?= __('paid_amount') ?></small>
                                <strong class="fs-5 text-success"><?= formatMoney($fin['paid_amount']) ?></strong>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-danger bg-opacity-10 rounded-3">
                                <small class="text-danger d-block"><?= __('remaining_amount') ?></small>
                                <strong class="fs-5 text-danger"><?= formatMoney($fin['remaining_amount']) ?></strong>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mb-4">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small fw-semibold text-muted"><?= __('progress_paid') ?></span>
                            <span class="small fw-bold text-success"><?= $fin['percentage_paid'] ?>% payé</span>
                        </div>
                        <div class="progress progress-saas">
                            <div class="progress-bar bg-success" role="progressbar" style="width: <?= $fin['percentage_paid'] ?>%;"></div>
                        </div>
                    </div>

                    <!-- Mensualités (10-Month Schedule) -->
                    <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-calendar3 me-1"></i> Échéancier des Mensualités</h6>
                    <div class="table-responsive" style="max-height: 220px; overflow-y: auto;">
                        <table class="table table-saas table-sm align-middle">
                            <thead>
                                <tr>
                                    <th><?= __('month') ?></th>
                                    <th><?= __('expected_amount') ?></th>
                                    <th><?= __('paid_amount') ?></th>
                                    <th><?= __('status') ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $sc): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= sanitize($sc['month_name']) ?></td>
                                        <td><?= formatMoney($sc['expected_amount']) ?></td>
                                        <td><?= formatMoney($sc['paid_amount']) ?></td>
                                        <td>
                                            <?php
                                            if ($sc['status'] === 'paid') {
                                                echo '<span class="badge bg-success">🟢 ' . __('payment_status_paid') . '</span>';
                                            } elseif ($sc['status'] === 'partial') {
                                                echo '<span class="badge bg-warning text-dark">🟠 ' . __('payment_status_partial') . '</span>';
                                            } else {
                                                echo '<span class="badge bg-danger">🔴 ' . __('payment_status_unpaid') . '</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Attendance Stats & Payment History Row -->
    <div class="row g-4">
        <!-- Attendance Stats -->
        <div class="col-12 col-lg-4">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="bi bi-calendar-check me-2"></i><?= __('attendance_stats') ?></h5>
                <div class="row g-2 text-center">
                    <div class="col-6">
                        <div class="p-3 bg-success bg-opacity-10 text-success rounded-3">
                            <h4 class="fw-bold mb-0"><?= $attStats['present'] ?></h4>
                            <small><?= __('present_days') ?></small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-danger bg-opacity-10 text-danger rounded-3">
                            <h4 class="fw-bold mb-0"><?= $attStats['absent'] ?></h4>
                            <small><?= __('absence_count') ?></small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-warning bg-opacity-10 text-warning rounded-3">
                            <h4 class="fw-bold mb-0"><?= $attStats['late'] ?></h4>
                            <small><?= __('late_count') ?></small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-info bg-opacity-10 text-info rounded-3">
                            <h4 class="fw-bold mb-0"><?= $attStats['justified'] ?></h4>
                            <small><?= __('justified_count') ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="col-12 col-lg-8">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="bi bi-clock-history me-2"></i><?= __('payment_history') ?></h5>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('receipt_no') ?></th>
                                <th><?= __('date') ?></th>
                                <th><?= __('paid_amount') ?></th>
                                <th><?= __('payment_mode') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-3">Aucun versement effectué.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payments as $py): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($py['receipt_no']) ?></span></td>
                                        <td><?= formatDate($py['payment_date']) ?></td>
                                        <td class="fw-bold text-success"><?= formatMoney($py['amount']) ?></td>
                                        <td><span class="badge bg-info bg-opacity-10 text-info"><?= __($py['payment_mode']) ?></span></td>
                                        <td>
                                            <a href="/payments/receipt.php?id=<?= $py['id'] ?>" class="btn btn-sm btn-light border" title="<?= __('print_receipt') ?>">
                                                <i class="bi bi-printer me-1"></i> Reçu
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
