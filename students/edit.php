<?php
// students/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$studentId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM students WHERE id = :id");
$stmt->execute([':id' => $studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash("Étudiant introuvable.", "danger");
    redirect('/students/index.php');
}

$stmtClasses = $db->query("SELECT id, name, formation FROM classes ORDER BY name ASC");
$classList = $stmtClasses->fetchAll();

$stmtLevels = $db->query("SELECT id, name FROM levels ORDER BY name ASC");
$levelList = $stmtLevels->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $cin = trim($_POST['cin'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $gender = trim($_POST['gender'] ?? 'male');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $levelId = !empty($_POST['level_id']) ? (int)$_POST['level_id'] : null;
    $formation = trim($_POST['formation'] ?? '');
    $status = trim($_POST['status'] ?? 'active');

    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Le nom et prénom de l'étudiant sont obligatoires.";
    }

    if (empty($levelId)) {
        $errors[] = "Le champ Niveau est obligatoire.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("
                UPDATE students 
                SET first_name = :fn, last_name = :ln, cin = :cin, dob = :dob, gender = :g,
                    phone = :p, email = :e, address = :addr, class_id = :cid, level_id = :lid, formation = :form, status = :st
                WHERE id = :id
            ");
            $stmtUpd->execute([
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':cin' => $cin,
                ':dob' => !empty($dob) ? $dob : null,
                ':g' => $gender,
                ':p' => $phone,
                ':e' => $email,
                ':addr' => $address,
                ':cid' => $classId,
                ':lid' => $levelId,
                ':form' => $formation,
                ':st' => $status,
                ':id' => $studentId
            ]);

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('update', 'students', "Modification de l'étudiant ID $studentId : $firstName $lastName");

            setFlash(__('msg_updated'), 'success');
            redirect('/students/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i><?= __('edit_student') ?></h3>
            <p class="text-muted mb-0">Modification de la fiche de <strong><?= sanitize($student['first_name'] . ' ' . $student['last_name']) ?></strong></p>
        </div>
        <a href="/students/view.php?id=<?= $studentId ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/students/edit.php?id=<?= $studentId ?>">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('matricule') ?></label>
                    <input type="text" class="form-control bg-light" value="<?= sanitize($student['matricule']) ?>" readonly>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('first_name') ?> *</label>
                    <input type="text" name="first_name" class="form-control" value="<?= sanitize($student['first_name']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('last_name') ?> *</label>
                    <input type="text" name="last_name" class="form-control" value="<?= sanitize($student['last_name']) ?>" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('cin') ?></label>
                    <input type="text" name="cin" class="form-control" value="<?= sanitize($student['cin'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('dob') ?></label>
                    <input type="date" name="dob" class="form-control" value="<?= sanitize($student['dob'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('gender') ?></label>
                    <select name="gender" class="form-select">
                        <option value="male" <?= ($student['gender'] === 'male') ? 'selected' : '' ?>><?= __('male') ?></option>
                        <option value="female" <?= ($student['gender'] === 'female') ? 'selected' : '' ?>><?= __('female') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('phone') ?></label>
                    <input type="text" name="phone" class="form-control" value="<?= sanitize($student['phone'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('email') ?></label>
                    <input type="email" name="email" class="form-control" value="<?= sanitize($student['email'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('status') ?></label>
                    <select name="status" class="form-select">
                        <option value="active" <?= ($student['status'] === 'active') ? 'selected' : '' ?>><?= __('active') ?></option>
                        <option value="inactive" <?= ($student['status'] === 'inactive') ? 'selected' : '' ?>><?= __('inactive') ?></option>
                        <option value="graduated" <?= ($student['status'] === 'graduated') ? 'selected' : '' ?>><?= __('graduated') ?></option>
                        <option value="dropped" <?= ($student['status'] === 'dropped') ? 'selected' : '' ?>><?= __('dropped') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold">Niveau *</label>
                    <select name="level_id" class="form-select" required>
                        <option value="">Sélectionner un niveau</option>
                        <?php foreach ($levelList as $lvl): ?>
                            <option value="<?= $lvl['id'] ?>" <?= ($student['level_id'] == $lvl['id']) ? 'selected' : '' ?>><?= sanitize($lvl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('assigned_class') ?></label>
                    <select name="class_id" class="form-select">
                        <option value=""><?= __('select_class') ?></option>
                        <?php foreach ($classList as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= ($student['class_id'] == $cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('formation') ?></label>
                    <input type="text" name="formation" class="form-control" value="<?= sanitize($student['formation'] ?? '') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('address') ?></label>
                    <input type="text" name="address" class="form-control" value="<?= sanitize($student['address'] ?? '') ?>">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/students/view.php?id=<?= $studentId ?>" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
