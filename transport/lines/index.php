<?php
// transport/lines/index.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();

$stmt = $db->query("
    SELECT l.*, 
           (SELECT COUNT(*) FROM student_transport st WHERE st.transport_line_id = l.id AND st.status = 'active') as students_count
    FROM transport_lines l
    ORDER BY l.name
");
$lines = $stmt->fetchAll();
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
            <h3 class="fw-bold mb-1"><i class="bi bi-geo-alt text-primary me-2"></i>Lignes de Transport</h3>
            <p class="text-muted mb-0">Gestion des itinéraires et des bus scolaires.</p>
        </div>
        <a href="/transport/lines/create.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> Nouvelle Ligne</a>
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

    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th>Nom de la Ligne</th>
                        <th>Départ</th>
                        <th>Arrêts principaux</th>
                        <th>Tarif Mensuel</th>
                        <th>Étudiants Inscrits</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($lines)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-geo-alt display-6 opacity-25 d-block mb-2"></i>
                                Aucune ligne de transport définie.
                                <div class="mt-2"><a href="/transport/lines/create.php" class="btn btn-primary btn-sm">Créer la première ligne</a></div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($lines as $l): ?>
                            <tr>
                                <td class="fw-bold text-dark">
                                    <i class="bi bi-bus-front text-info me-2"></i><?= sanitize($l['name']) ?>
                                </td>
                                <td><?= sanitize($l['departure_point']) ?></td>
                                <td><small class="text-muted"><?= sanitize($l['stops'] ?? 'Non définis') ?></small></td>
                                <td class="fw-bold text-success"><?= formatMoney($l['monthly_fee']) ?></td>
                                <td>
                                    <span class="badge bg-secondary rounded-pill px-3"><?= $l['students_count'] ?> étudiant(s)</span>
                                </td>
                                <td>
                                    <?php if ($l['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="/transport/lines/edit.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-light border" title="Modifier"><i class="bi bi-pencil text-primary"></i></a>
                                        <form method="POST" action="/transport/lines/delete.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette ligne de transport ?');" class="m-0 p-0">
                                            <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-light border" title="Supprimer"><i class="bi bi-trash text-danger"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
