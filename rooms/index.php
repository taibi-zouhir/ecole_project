<?php
// rooms/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$stmt = $db->query("SELECT * FROM rooms ORDER BY name");
$rooms = $stmt->fetchAll();
$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-door-open text-primary me-2"></i>Gestion des Salles</h3>
            <p class="text-muted mb-0">Définissez les salles pour l'emploi du temps.</p>
        </div>
        <a href="/rooms/create.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> Nouvelle Salle</a>
    </div>

    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th>Nom de la Salle</th>
                        <th>Numéro</th>
                        <th>Capacité</th>
                        <th>Type</th>
                        <th>Équipement</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rooms)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-3">Aucune salle définie.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rooms as $r): ?>
                            <tr>
                                <td class="fw-bold text-dark">
                                    <i class="bi bi-door-closed text-info me-2"></i><?= sanitize($r['name']) ?>
                                </td>
                                <td><?= sanitize($r['number'] ?? '-') ?></td>
                                <td><span class="badge bg-secondary rounded-pill px-3"><?= sanitize($r['capacity']) ?> places</span></td>
                                <td>
                                    <?php
                                    $typeBadge = 'bg-light text-dark border';
                                    if ($r['type'] === 'laboratoire') $typeBadge = 'bg-warning text-dark';
                                    if ($r['type'] === 'salle_informatique') $typeBadge = 'bg-info text-dark';
                                    if ($r['type'] === 'amphitheatre') $typeBadge = 'bg-primary';
                                    ?>
                                    <span class="badge <?= $typeBadge ?>"><?= sanitize(str_replace('_', ' ', ucfirst($r['type']))) ?></span>
                                </td>
                                <td><small class="text-muted"><?= sanitize($r['equipment'] ?? '-') ?></small></td>
                                <td>
                                    <?php if ($r['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inutile</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="#" class="btn btn-sm btn-light border"><i class="bi bi-pencil text-primary"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
