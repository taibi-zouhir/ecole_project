<?php
// rooms/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $name = trim($_POST['name']);
    $number = trim($_POST['number']);
    $capacity = (int)$_POST['capacity'];
    $type = trim($_POST['type']);
    $equipment = trim($_POST['equipment']);

    $stmtCheck = $db->prepare("SELECT id FROM rooms WHERE name = :n");
    $stmtCheck->execute([':n' => $name]);
    if ($stmtCheck->fetch()) {
        setFlash("Une salle avec ce nom existe déjà.", "danger");
    } else {
        $stmtIns = $db->prepare("
            INSERT INTO rooms (name, number, capacity, type, equipment, status)
            VALUES (:name, :number, :cap, :type, :eq, 'active')
        ");
        if ($stmtIns->execute([
            ':name' => $name,
            ':number' => $number,
            ':cap' => $capacity,
            ':type' => $type,
            ':eq' => $equipment
        ])) {
            setFlash("Salle créée avec succès.", "success");
            redirect('/rooms/index.php');
        } else {
            setFlash("Erreur lors de la création de la salle.", "danger");
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Nouvelle Salle</h3>
            <p class="text-muted mb-0">Créer une salle ou un laboratoire pour l'établissement.</p>
        </div>
        <a href="/rooms/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Nom de la Salle <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="ex: Salle 3, Labo Info..." required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Numéro / Bâtiment</label>
                    <input type="text" name="number" class="form-control" placeholder="ex: Bât. A - 103">
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Capacité (Places) <span class="text-danger">*</span></label>
                    <input type="number" name="capacity" class="form-control" value="30" min="1" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Type de Salle <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="salle_normale">Salle Normale</option>
                        <option value="laboratoire">Laboratoire</option>
                        <option value="salle_informatique">Salle Informatique</option>
                        <option value="amphitheatre">Amphithéâtre</option>
                        <option value="autre">Autre</option>
                    </select>
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Équipement disponible</label>
                    <textarea name="equipment" class="form-control" rows="2" placeholder="ex: Vidéoprojecteur, 20 PCs, Climatisation..."></textarea>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Créer la salle</button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
