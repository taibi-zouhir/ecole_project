<?php
// enrollments/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$sql = "
    SELECT e.*, 
           s.first_name, s.last_name, s.matricule,
           c.name as class_name,
           IFNULL(p.total_p, 0) as total_paid
    FROM enrollments e
    JOIN students s ON e.student_id = s.id
    LEFT JOIN classes c ON e.class_id = c.id
    LEFT JOIN (SELECT enrollment_id, SUM(amount) as total_p FROM payments GROUP BY enrollment_id) p ON e.id = p.enrollment_id
    ORDER BY e.id DESC
";
$stmt = $db->query($sql);
$enrollments = $stmt->fetchAll();

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-card-checklist text-primary me-2"></i><?= __('enrollments') ?></h3>
            <p class="text-muted mb-0">Gestion des inscriptions aux formations et des contrats financiers</p>
        </div>
        <a href="/enrollments/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> <?= __('add_enrollment') ?>
        </a>
    </div>

    <!-- Table Card -->
    <div class="card card-saas p-3">
        <div class="table-responsive">
            <table class="table table-saas table-sm align-middle" style="font-size: 0.85rem;">
                <thead>
                    <tr>
                        <th><?= __('matricule') ?></th>
                        <th><?= __('students') ?></th>
                        <th><?= __('assigned_class') ?></th>
                        <th><?= __('formation') ?></th>
                        <th><?= __('final_amount') ?></th>
                        <th><?= __('paid_amount') ?></th>
                        <th><?= __('remaining_amount') ?></th>
                        <th><?= __('status') ?></th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($enrollments)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">Aucune inscription enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($enrollments as $e): ?>
                            <?php 
                            $remaining = max(0, $e['final_amount'] - $e['total_paid']); 
                            ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($e['matricule']) ?></span></td>
                                <td class="fw-semibold">
                                    <a href="/students/view.php?id=<?= $e['student_id'] ?>" class="text-decoration-none text-dark">
                                        <?= sanitize($e['first_name'] . ' ' . $e['last_name']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($e['class_name'] ?? '-') ?></td>
                                <td><?= sanitize($e['formation'] ?? '-') ?></td>
                                <td class="fw-bold"><?= formatMoney($e['final_amount']) ?></td>
                                <td class="fw-bold text-success"><?= formatMoney($e['total_paid']) ?></td>
                                <td class="fw-bold <?= ($remaining > 0) ? 'text-danger' : 'text-muted' ?>"><?= formatMoney($remaining) ?></td>
                                <td>
                                    <span class="badge bg-info"><?= __($e['status']) ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/payments/student_finance.php?student_id=<?= $e['student_id'] ?>" class="btn btn-light border text-success" title="Finance"><i class="bi bi-cash-coin"></i></a>
                                        <a href="/enrollments/edit.php?id=<?= $e['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <a href="/enrollments/delete.php?id=<?= $e['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
