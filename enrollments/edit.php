<?php
// enrollments/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$enrollmentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT e.*, s.first_name, s.last_name FROM enrollments e JOIN students s ON e.student_id = s.id WHERE e.id = :id");
$stmt->execute([':id' => $enrollmentId]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    setFlash("Inscription introuvable.", "danger");
    redirect('/enrollments/index.php');
}

$classes = $db->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $formation = trim($_POST['formation'] ?? '');
    $academicYear = trim($_POST['academic_year'] ?? '');
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);
    $status = trim($_POST['status'] ?? 'enrolled');

    if (empty($errors)) {
        try {
            $finalAmount = max(0, $totalAmount - $discount);

            $stmtUpd = $db->prepare("
                UPDATE enrollments 
                SET class_id = :cid, formation = :form, academic_year = :year,
                    total_amount = :tot, discount = :disc, final_amount = :fin, status = :st
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':cid' => $classId,
                ':form' => $formation,
                ':year' => $academicYear,
                ':tot' => $totalAmount,
                ':disc' => $discount,
                ':fin' => $finalAmount,
                ':st' => $status,
                ':id' => $enrollmentId
            ]);

            // Sync payment schedules for updated amount
            syncPaymentSchedule($enrollmentId);

            setFlash(__('msg_updated'), 'success');
            redirect('/enrollments/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i><?= __('edit') ?> Inscription</h3>
            <p class="text-muted mb-0">Modifier le contrat d'inscription de <strong><?= sanitize($enrollment['first_name'] . ' ' . $enrollment['last_name']) ?></strong></p>
        </div>
        <a href="/enrollments/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/enrollments/edit.php?id=<?= $enrollmentId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('assigned_class') ?></label>
                    <select name="class_id" class="form-select">
                        <option value=""><?= __('select_class') ?></option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= ($enrollment['class_id'] == $cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('formation') ?></label>
                    <input type="text" name="formation" class="form-control" value="<?= sanitize($enrollment['formation'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('academic_year') ?></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize($enrollment['academic_year']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('formation_amount') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="total_amount" class="form-control" value="<?= sanitize($enrollment['total_amount']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('discount') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="discount" class="form-control" value="<?= sanitize($enrollment['discount']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('status') ?></label>
                    <select name="status" class="form-select">
                        <option value="enrolled" <?= ($enrollment['status'] === 'enrolled') ? 'selected' : '' ?>><?= __('enrolled') ?></option>
                        <option value="in_progress" <?= ($enrollment['status'] === 'in_progress') ? 'selected' : '' ?>><?= __('in_progress') ?></option>
                        <option value="completed" <?= ($enrollment['status'] === 'completed') ? 'selected' : '' ?>><?= __('completed') ?></option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/enrollments/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
