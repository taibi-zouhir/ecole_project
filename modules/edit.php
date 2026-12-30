<?php
// modules/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$moduleId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM modules WHERE id = :id");
$stmt->execute([':id' => $moduleId]);
$module = $stmt->fetch();

if (!$module) {
    setFlash("Module introuvable.", "danger");
    redirect('/modules/index.php');
}

$allSubjects = $db->query("SELECT id, name, code FROM subjects ORDER BY name ASC")->fetchAll();

// Attached subjects
$stmtAttached = $db->prepare("SELECT subject_id FROM module_subjects WHERE module_id = :mid");
$stmtAttached->execute([':mid' => $moduleId]);
$attachedSubjectIds = $stmtAttached->fetchAll(PDO::FETCH_COLUMN);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $code = trim($_POST['code'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $semester = trim($_POST['semester'] ?? 'S1');
    $hours = (int)($_POST['hours'] ?? 0);
    $selectedSubjectIds = $_POST['subject_ids'] ?? [];

    if (empty($name) || empty($code)) {
        $errors[] = "Le nom et le code du module sont obligatoires.";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $stmtUpd = $db->prepare("
                UPDATE modules 
                SET name = :n, code = :c, description = :d, semester = :sem, hours = :h 
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':n' => $name,
                ':c' => $code,
                ':d' => $description,
                ':sem' => $semester,
                ':h' => $hours,
                ':id' => $moduleId
            ]);

            // Sync attached subjects
            $db->prepare("DELETE FROM module_subjects WHERE module_id = :mid")->execute([':mid' => $moduleId]);
            
            if (!empty($selectedSubjectIds)) {
                $stmtMS = $db->prepare("INSERT INTO module_subjects (module_id, subject_id) VALUES (:mid, :sid)");
                foreach ($selectedSubjectIds as $sid) {
                    $stmtMS->execute([':mid' => $moduleId, ':sid' => (int)$sid]);
                }
            }

            $db->commit();
            setFlash(__('msg_updated'), 'success');
            redirect('/modules/index.php');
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
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i><?= __('edit_module') ?></h3>
            <p class="text-muted mb-0">Modifier les matières et détails du module <strong><?= sanitize($module['name']) ?></strong></p>
        </div>
        <a href="/modules/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/modules/edit.php?id=<?= $moduleId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('module_code') ?> *</label>
                    <input type="text" name="code" class="form-control" value="<?= sanitize($module['code']) ?>" required>
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label fw-semibold">Nom du Module *</label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($module['name']) ?>" required>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('semester') ?></label>
                    <select name="semester" class="form-select">
                        <option value="Semestre 1" <?= ($module['semester'] === 'Semestre 1') ? 'selected' : '' ?>>Semestre 1 (S1)</option>
                        <option value="Semestre 2" <?= ($module['semester'] === 'Semestre 2') ? 'selected' : '' ?>>Semestre 2 (S2)</option>
                        <option value="Semestre 3" <?= ($module['semester'] === 'Semestre 3') ? 'selected' : '' ?>>Semestre 3 (S3)</option>
                        <option value="Semestre 4" <?= ($module['semester'] === 'Semestre 4') ? 'selected' : '' ?>>Semestre 4 (S4)</option>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('hours_count') ?></label>
                    <input type="number" name="hours" class="form-control" value="<?= sanitize($module['hours']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('description') ?></label>
                    <textarea name="description" class="form-control" rows="2"><?= sanitize($module['description'] ?? '') ?></textarea>
                </div>
                
                <!-- Subject checkboxes -->
                <div class="col-12 mt-4">
                    <label class="form-label fw-semibold text-primary"><i class="bi bi-journal-check me-1"></i> <?= __('associated_subjects') ?></label>
                    <p class="text-muted small">Cochez les matières appartenant à ce module :</p>
                    <div class="row g-2 border rounded p-3 bg-light">
                        <?php foreach ($allSubjects as $sub): ?>
                            <div class="col-12 col-md-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="subject_ids[]" value="<?= $sub['id'] ?>" id="sub_<?= $sub['id'] ?>" <?= in_array($sub['id'], $attachedSubjectIds) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="sub_<?= $sub['id'] ?>">
                                        <strong><?= sanitize($sub['code']) ?></strong> - <?= sanitize($sub['name']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/modules/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
