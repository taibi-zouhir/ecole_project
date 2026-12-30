<?php
// transport/lines/edit.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash("ID invalide.", "danger");
    redirect('/transport/lines/index.php');
}

$stmt = $db->prepare("SELECT * FROM transport_lines WHERE id = ?");
$stmt->execute([$id]);
$line = $stmt->fetch();

if (!$line) {
    setFlash("Ligne introuvable.", "danger");
    redirect('/transport/lines/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $departure = trim($_POST['departure_point']);
    $stops = trim($_POST['stops']);
    $fee = (float)$_POST['monthly_fee'];
    $desc = trim($_POST['description']);
    $status = $_POST['status'] ?? 'active';

    $stmtUpd = $db->prepare("
        UPDATE transport_lines 
        SET name = :name, description = :desc, departure_point = :dep, stops = :stops, monthly_fee = :fee, status = :status
        WHERE id = :id
    ");

    if ($stmtUpd->execute([
        ':name' => $name,
        ':desc' => $desc,
        ':dep' => $departure,
        ':stops' => $stops,
        ':fee' => $fee,
        ':status' => $status,
        ':id' => $id
    ])) {
        setFlash("Ligne de transport modifiée avec succès.", "success");
        redirect('/transport/lines/index.php');
    } else {
        setFlash("Erreur lors de la modification de la ligne.", "danger");
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Modifier la Ligne de Transport</h3>
            <p class="text-muted mb-0">Modifier les détails de la ligne.</p>
        </div>
        <a href="/transport/lines/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Nom de la Ligne <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="<?= sanitize($line['name']) ?>" required>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tarif Mensuel (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="monthly_fee" class="form-control" value="<?= sanitize($line['monthly_fee']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Point de Départ <span class="text-danger">*</span></label>
                    <input type="text" name="departure_point" class="form-control" value="<?= sanitize($line['departure_point']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Arrêts Principaux</label>
                    <input type="text" name="stops" class="form-control" value="<?= sanitize($line['stops']) ?>">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Description / Détails</label>
                    <textarea name="description" class="form-control" rows="3"><?= sanitize($line['description']) ?></textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Statut</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $line['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $line['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Enregistrer les modifications</button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
