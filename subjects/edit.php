<?php
// subjects/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$subjectId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM subjects WHERE id = :id");
$stmt->execute([':id' => $subjectId]);
$subject = $stmt->fetch();

if (!$subject) {
    setFlash("Matière introuvable.", "danger");
    redirect('/subjects/index.php');
}

$teachers = $db->query("SELECT id, first_name, last_name FROM teachers WHERE status = 'active' ORDER BY first_name ASC")->fetchAll();
$classes = $db->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $teacherId = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $hours = (int)($_POST['hours'] ?? 0);

    if (empty($name) || empty($code)) {
        $errors[] = "Le nom et le code sont obligatoires.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("
                UPDATE subjects 
                SET name = :n, code = :c, description = :d, teacher_id = :tid, hours = :h, class_id = :cid
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':n' => $name,
                ':c' => $code,
                ':d' => $description,
                ':tid' => $teacherId,
                ':h' => $hours,
                ':cid' => $classId,
                ':id' => $subjectId
            ]);

            setFlash(__('msg_updated'), 'success');
            redirect('/subjects/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i><?= __('edit_subject') ?></h3>
            <p class="text-muted mb-0">Modifier les détails de la matière <strong><?= sanitize($subject['name']) ?></strong></p>
        </div>
        <a href="/subjects/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/subjects/edit.php?id=<?= $subjectId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('subject_code') ?> *</label>
                    <input type="text" name="code" class="form-control" value="<?= sanitize($subject['code']) ?>" required>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold">Nom de la matière *</label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($subject['name']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('hours_count') ?></label>
                    <input type="number" name="hours" class="form-control" value="<?= sanitize($subject['hours']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('responsible_teacher') ?></label>
                    <select name="teacher_id" class="form-select">
                        <option value="">-- Sélectionner un professeur --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= ($subject['teacher_id'] == $t['id']) ? 'selected' : '' ?>><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold">Classe concernée</label>
                    <select name="class_id" class="form-select">
                        <option value="">-- Toutes les classes --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($subject['class_id'] == $c['id']) ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('description') ?></label>
                    <textarea name="description" class="form-control" rows="3"><?= sanitize($subject['description'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/subjects/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
