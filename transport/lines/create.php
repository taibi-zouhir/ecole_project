<?php
// transport/lines/create.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $name = trim($_POST['name']);
    $departure = trim($_POST['departure_point']);
    $stops = trim($_POST['stops']);
    $fee = (float)$_POST['monthly_fee'];
    $desc = trim($_POST['description']);

    $stmt = $db->prepare("
        INSERT INTO transport_lines (name, description, departure_point, stops, monthly_fee, status)
        VALUES (:name, :desc, :dep, :stops, :fee, 'active')
    ");

    if ($stmt->execute([
        ':name' => $name,
        ':desc' => $desc,
        ':dep' => $departure,
        ':stops' => $stops,
        ':fee' => $fee
    ])) {
        setFlash("Ligne de transport créée avec succès.", "success");
        redirect('/transport/lines/index.php');
    } else {
        setFlash("Erreur lors de la création de la ligne.", "danger");
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Nouvelle Ligne de Transport</h3>
            <p class="text-muted mb-0">Créer un nouvel itinéraire de bus.</p>
        </div>
        <a href="/transport/lines/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/index.php">
                <i class="bi bi-speedometer2 me-1"></i> Vue Générale
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/transport/lines/index.php">
                <i class="bi bi-geo-alt me-1"></i> Lignes de Transport
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/students/index.php">
                <i class="bi bi-people me-1"></i> Étudiants Inscrits
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/payments/index.php">
                <i class="bi bi-cash-stack me-1"></i> Paiements
            </a>
        </li>
    </ul>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Nom de la Ligne <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="ex: Ligne 1, Bus A..." required>
                </div>
                
                <div class="col-md-4">
                    <label class="form-label fw-bold">Tarif Mensuel (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="monthly_fee" class="form-control" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Point de Départ <span class="text-danger">*</span></label>
                    <input type="text" name="departure_point" class="form-control" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Arrêts Principaux</label>
                    <input type="text" name="stops" class="form-control" placeholder="ex: Tabriquet, Hay Riad...">
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-bold">Description / Détails</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Créer la ligne</button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
