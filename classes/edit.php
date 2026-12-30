<?php
// classes/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$classId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM classes WHERE id = :id");
$stmt->execute([':id' => $classId]);
$class = $stmt->fetch();

if (!$class) {
    setFlash("Classe introuvable.", "danger");
    redirect('/classes/index.php');
}

$teachers = $db->query("SELECT id, first_name, last_name FROM teachers WHERE status = 'active' ORDER BY first_name ASC")->fetchAll();
$levels = $db->query("SELECT id, name FROM levels ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $levelId = !empty($_POST['level_id']) ? (int)$_POST['level_id'] : null;
    $level = trim($_POST['level'] ?? '');
    $formation = trim($_POST['formation'] ?? '');
    $academicYear = trim($_POST['academic_year'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $teacherId = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;
    $maxStudents = (int)($_POST['max_students'] ?? 30);

    if ($levelId) {
        foreach ($levels as $lv) {
            if ($lv['id'] == $levelId) {
                $level = $lv['name'];
                break;
            }
        }
    }

    if (empty($name) || empty($code)) {
        $errors[] = "Le nom et le code de la classe sont obligatoires.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("
                UPDATE classes 
                SET name = :n, code = :c, level_id = :lid, level = :l, formation = :f, academic_year = :y, room = :r, teacher_id = :tid, max_students = :max
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':n' => $name,
                ':c' => $code,
                ':lid' => $levelId,
                ':l' => $level,
                ':f' => $formation,
                ':y' => $academicYear,
                ':r' => $room,
                ':tid' => $teacherId,
                ':max' => $maxStudents,
                ':id' => $classId
            ]);

            setFlash(__('msg_updated'), 'success');
            redirect('/classes/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-teal me-2"></i><?= __('edit_class') ?></h3>
            <p class="text-muted mb-0">Modifier la classe <strong><?= sanitize($class['name']) ?></strong></p>
        </div>
        <a href="/classes/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/classes/edit.php?id=<?= $classId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('class_code') ?> *</label>
                    <input type="text" name="code" class="form-control" value="<?= sanitize($class['code']) ?>" required>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold">Nom de la Classe *</label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($class['name']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('level') ?></label>
                    <select name="level_id" class="form-select">
                        <option value="">-- Sélectionner un niveau --</option>
                        <?php foreach ($levels as $lv): ?>
                            <option value="<?= $lv['id'] ?>" <?= ($class['level_id'] == $lv['id']) ? 'selected' : '' ?>><?= sanitize($lv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('formation') ?></label>
                    <input type="text" name="formation" class="form-control" value="<?= sanitize($class['formation'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('room') ?></label>
                    <input type="text" name="room" class="form-control" value="<?= sanitize($class['room'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('academic_year') ?></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize($class['academic_year']) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('responsible_teacher') ?></label>
                    <select name="teacher_id" class="form-select">
                        <option value="">-- Sélectionner un professeur --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>" <?= ($class['teacher_id'] == $t['id']) ? 'selected' : '' ?>><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('max_students') ?></label>
                    <input type="number" name="max_students" class="form-control" value="<?= sanitize($class['max_students']) ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/classes/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
