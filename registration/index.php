<?php
// registration/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$stmt = $db->query("
    SELECT r.*, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM registration_fees r
    JOIN students s ON r.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    ORDER BY r.id DESC
");
$registrations = $stmt->fetchAll();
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
            <h3 class="fw-bold mb-1"><i class="bi bi-cash-coin text-primary me-2"></i>Frais d'inscription</h3>
            <p class="text-muted mb-0">Gestion des paiements des frais d'inscription.</p>
        </div>
        <a href="/registration/create.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> Nouveau</a>
    </div>

    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Étudiant</th>
                        <th>Année Scolaire</th>
                        <th>Montant Final</th>
                        <th>Payé</th>
                        <th>Reste</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($registrations)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-3">Aucun frais d'inscription trouvé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registrations as $r): 
                            $reste = max(0, $r['final_amount'] - $r['paid_amount']);
                        ?>
                            <tr>
                                <td>#<?= sanitize($r['id']) ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar-sm bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center me-3">
                                            <?= mb_substr($r['first_name'], 0, 1) ?><?= mb_substr($r['last_name'], 0, 1) ?>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold"><a href="/students/view.php?id=<?= $r['student_id'] ?>" class="text-dark text-decoration-none"><?= sanitize($r['first_name'] . ' ' . $r['last_name']) ?></a></h6>
                                            <small class="text-muted"><?= sanitize($r['matricule']) ?> • <?= sanitize($r['class_name'] ?? 'Aucune classe') ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= sanitize($r['academic_year']) ?></td>
                                <td class="fw-bold text-dark"><?= formatMoney($r['final_amount']) ?></td>
                                <td class="fw-bold text-success"><?= formatMoney($r['paid_amount']) ?></td>
                                <td class="fw-bold <?= $reste > 0 ? 'text-danger' : 'text-success' ?>"><?= formatMoney($reste) ?></td>
                                <td>
                                    <?php if ($r['status'] === 'paid'): ?>
                                        <span class="badge bg-success">Payé</span>
                                    <?php elseif ($r['status'] === 'partial'): ?>
                                        <span class="badge bg-warning text-dark">Partiel</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Non Payé</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                            Actions
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <?php if ($reste > 0): ?>
                                            <li><a class="dropdown-item" href="/registration/payment.php?id=<?= $r['id'] ?>"><i class="bi bi-cash me-2 text-success"></i>Payer</a></li>
                                            <?php endif; ?>
                                            <li><a class="dropdown-item" href="/registration/edit.php?id=<?= $r['id'] ?>"><i class="bi bi-pencil me-2 text-primary"></i>Modifier</a></li>
                                            <?php if ($r['paid_amount'] > 0): ?>
                                            <li><a class="dropdown-item" href="/registration/receipt.php?id=<?= $r['id'] ?>"><i class="bi bi-printer me-2 text-info"></i>Reçu</a></li>
                                            <?php endif; ?>
                                        </ul>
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
