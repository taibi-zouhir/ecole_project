<?php
// transport/students/index.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();

$stmt = $db->query("
    SELECT st.*, s.first_name, s.last_name, s.matricule, c.name as class_name, l.name as line_name
    FROM student_transport st
    JOIN students s ON st.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    LEFT JOIN transport_lines l ON st.transport_line_id = l.id
    ORDER BY s.first_name, s.last_name
");
$students = $stmt->fetchAll();
$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-people text-primary me-2"></i>Étudiants Inscrits au Transport</h3>
            <p class="text-muted mb-0">Gérez l'affectation des étudiants aux lignes de transport.</p>
        </div>
        <a href="/transport/students/assign.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> Affecter un Étudiant</a>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/index.php">
                <i class="bi bi-speedometer2 me-1"></i> Vue Générale
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/lines/index.php">
                <i class="bi bi-geo-alt me-1"></i> Lignes de Transport
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/transport/students/index.php">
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
                        <th>Étudiant</th>
                        <th>Ligne</th>
                        <th>Point d'arrêt</th>
                        <th>Tarif Mensuel</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">Aucun étudiant n'est inscrit au transport.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                            <?= mb_substr($st['first_name'], 0, 1) ?><?= mb_substr($st['last_name'], 0, 1) ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold"><a href="/students/view.php?id=<?= $st['student_id'] ?>" class="text-dark text-decoration-none"><?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?></a></h6>
                                            <small class="text-muted"><?= sanitize($st['matricule']) ?> • <?= sanitize($st['class_name'] ?? 'Aucune classe') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <i class="bi bi-bus-front text-info me-2"></i><span class="fw-semibold text-dark"><?= sanitize($st['line_name'] ?? 'Non assigné') ?></span>
                                </td>
                                <td><?= sanitize($st['stop_point']) ?></td>
                                <td class="fw-bold text-success"><?= formatMoney($st['monthly_fee']) ?></td>
                                <td>
                                    <?php if ($st['status'] === 'active' && $st['uses_transport']): ?>
                                        <span class="badge bg-success">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <a href="/transport/payments/create.php?student_id=<?= $st['student_id'] ?>" class="btn btn-sm btn-outline-success" title="Paiements Transport">
                                            <i class="bi bi-cash me-1"></i>Paiements
                                        </a>
                                        <a href="/payments/student_finance.php?student_id=<?= $st['student_id'] ?>" class="btn btn-sm btn-outline-primary" title="Fiche Financière">
                                            <i class="bi bi-wallet2"></i>
                                        </a>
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
