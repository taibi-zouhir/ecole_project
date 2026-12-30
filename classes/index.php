<?php
// classes/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');

$whereSql = '';
$params = [];

if ($search !== '') {
    $whereSql = "WHERE (c.name LIKE :q OR c.code LIKE :q OR c.formation LIKE :q)";
    $params[':q'] = "%$search%";
}

$sql = "
    SELECT c.*, 
           t.first_name as teacher_fn, t.last_name as teacher_ln,
           (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) as enrolled_count
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    $whereSql
    ORDER BY c.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-building text-teal me-2"></i><?= __('classes') ?></h3>
            <p class="text-muted mb-0">Gestion des groupes, salles de cours et responsables pédagogiques</p>
        </div>
        <a href="/classes/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> <?= __('add_class') ?>
        </a>
    </div>

    <!-- Search Card -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/classes/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-10">
                <input type="text" name="q" class="form-control" placeholder="Rechercher par nom, code ou formation..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-search"></i> <?= __('search') ?></button>
            </div>
        </form>
    </div>

    <!-- Classes Table -->
    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th><?= __('class_code') ?></th>
                        <th>Nom de la Classe</th>
                        <th><?= __('formation') ?></th>
                        <th><?= __('room') ?></th>
                        <th><?= __('responsible_teacher') ?></th>
                        <th>Effectif</th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($classes)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Aucune classe enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($classes as $c): ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($c['code']) ?></span></td>
                                <td class="fw-semibold">
                                    <a href="/classes/view.php?id=<?= $c['id'] ?>" class="text-decoration-none text-dark">
                                        <?= sanitize($c['name']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($c['formation'] ?? '-') ?></td>
                                <td><span class="badge bg-secondary"><?= sanitize($c['room'] ?? '-') ?></span></td>
                                <td>
                                    <?php if ($c['teacher_fn']): ?>
                                        <span class="fw-semibold text-dark"><?= sanitize($c['teacher_fn'] . ' ' . $c['teacher_ln']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-info bg-opacity-10 text-info fw-bold">
                                        <?= $c['enrolled_count'] ?> / <?= $c['max_students'] ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/classes/view.php?id=<?= $c['id'] ?>" class="btn btn-light border" title="<?= __('view') ?>"><i class="bi bi-eye"></i></a>
                                        <a href="/classes/edit.php?id=<?= $c['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <a href="/classes/delete.php?id=<?= $c['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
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
