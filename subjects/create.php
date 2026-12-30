<?php
// subjects/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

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
        $errors[] = "Le nom et le code de la matière sont obligatoires.";
    }

    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO subjects (name, code, description, teacher_id, hours, class_id)
                VALUES (:n, :c, :d, :tid, :h, :cid)
            ");
            $stmt->execute([
                ':n' => $name,
                ':c' => $code,
                ':d' => $description,
                ':tid' => $teacherId,
                ':h' => $hours,
                ':cid' => $classId
            ]);

            setFlash(__('msg_added'), 'success');
            redirect('/subjects/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'enregistrement (Code déjà utilisé ?). " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-plus text-primary me-2"></i><?= __('add_subject') ?></h3>
            <p class="text-muted mb-0">Définir une nouvelle matière d'enseignement</p>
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
        <form method="POST" action="/subjects/create.php">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('subject_code') ?> *</label>
                    <input type="text" name="code" class="form-control" placeholder="ex: MAT-101" required>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold">Nom de la matière *</label>
                    <input type="text" name="name" class="form-control" placeholder="ex: Math" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('hours_count') ?></label>
                    <input type="number" name="hours" class="form-control" placeholder="40">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('responsible_teacher') ?></label>
                    <select name="teacher_id" class="form-select">
                        <option value="">-- Sélectionner un professeur --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold">Classe concernée</label>
                    <select name="class_id" class="form-select">
                        <option value="">-- Toutes les classes --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= sanitize($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('description') ?></label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Objectifs pédagogiques et syllabus..."></textarea>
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
