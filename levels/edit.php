<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

$stmt = $db->prepare("SELECT * FROM levels WHERE id = :id");
$stmt->execute([':id' => $id]);
$level = $stmt->fetch();

if (!$level) {
    setFlash("Niveau introuvable.", "danger");
    redirect('/levels/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');

    if (empty($name)) {
        $errors[] = "Le nom du niveau est obligatoire.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("UPDATE levels SET name = :n WHERE id = :id");
            $stmtUpd->execute([':n' => $name, ':id' => $id]);
            setFlash("Le niveau a été modifié avec succès.", 'success');
            redirect('/levels/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'enregistrement. Ce niveau existe peut-être déjà.";
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i>Modifier un niveau</h3>
            <p class="text-muted mb-0">Modification du niveau : <?= sanitize($level['name']) ?></p>
        </div>
        <a href="/levels/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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

    <div class="card card-saas p-4" style="max-width: 600px;">
        <form method="POST" action="/levels/edit.php?id=<?= $id ?>">
            <div class="mb-4">
                <label class="form-label fw-semibold">Nom du niveau *</label>
                <input type="text" name="name" class="form-control" required value="<?= sanitize($level['name']) ?>">
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/levels/index.php" class="btn btn-light border">Annuler</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
