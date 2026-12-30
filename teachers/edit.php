<?php
// teachers/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$teacherId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM teachers WHERE id = :id");
$stmt->execute([':id' => $teacherId]);
$teacher = $stmt->fetch();

if (!$teacher) {
    setFlash("Professeur introuvable.", "danger");
    redirect('/teachers/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $cin = trim($_POST['cin'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $specialty = trim($_POST['specialty'] ?? '');
    $hireDate = trim($_POST['hire_date'] ?? '');
    $salary = (float)($_POST['salary'] ?? 0);
    $status = trim($_POST['status'] ?? 'active');

    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Le nom et prénom sont obligatoires.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("
                UPDATE teachers 
                SET first_name = :fn, last_name = :ln, cin = :cin, phone = :p, email = :e,
                    address = :addr, specialty = :sp, hire_date = :hd, salary = :sal, status = :st
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':cin' => $cin,
                ':p' => $phone,
                ':e' => $email,
                ':addr' => $address,
                ':sp' => $specialty,
                ':hd' => $hireDate,
                ':sal' => $salary,
                ':st' => $status,
                ':id' => $teacherId
            ]);

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('update', 'teachers', "Modification de l'enseignant ID $teacherId : $firstName $lastName");

            setFlash(__('msg_updated'), 'success');
            redirect('/teachers/view.php?id=' . $teacherId);
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-purple me-2"></i><?= __('edit_teacher') ?></h3>
            <p class="text-muted mb-0">Modifier les informations de <strong><?= sanitize($teacher['first_name'] . ' ' . $teacher['last_name']) ?></strong></p>
        </div>
        <a href="/teachers/view.php?id=<?= $teacherId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/teachers/edit.php?id=<?= $teacherId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('first_name') ?> *</label>
                    <input type="text" name="first_name" class="form-control" value="<?= sanitize($teacher['first_name']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('last_name') ?> *</label>
                    <input type="text" name="last_name" class="form-control" value="<?= sanitize($teacher['last_name']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('cin') ?></label>
                    <input type="text" name="cin" class="form-control" value="<?= sanitize($teacher['cin'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('specialty') ?></label>
                    <input type="text" name="specialty" class="form-control" value="<?= sanitize($teacher['specialty'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('hire_date') ?></label>
                    <input type="date" name="hire_date" class="form-control" value="<?= sanitize($teacher['hire_date'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('phone') ?></label>
                    <input type="text" name="phone" class="form-control" value="<?= sanitize($teacher['phone'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('email') ?></label>
                    <input type="email" name="email" class="form-control" value="<?= sanitize($teacher['email'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('salary') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="salary" class="form-control" value="<?= sanitize($teacher['salary']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('status') ?></label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($teacher['status'] === 'active') ? 'selected' : '' ?>><?= __('active') ?></option>
                        <option value="inactive" <?= ($teacher['status'] === 'inactive') ? 'selected' : '' ?>><?= __('inactive') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold"><?= __('address') ?></label>
                    <input type="text" name="address" class="form-control" value="<?= sanitize($teacher['address'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/teachers/view.php?id=<?= $teacherId ?>" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
