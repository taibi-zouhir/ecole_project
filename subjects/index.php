<?php
// subjects/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');

$whereSql = '';
$params = [];

if ($search !== '') {
    $whereSql = "WHERE (s.name LIKE :q OR s.code LIKE :q)";
    $params[':q'] = "%$search%";
}

$sql = "
    SELECT s.*, 
           t.first_name as teacher_fn, t.last_name as teacher_ln,
           c.name as class_name
    FROM subjects s
    LEFT JOIN teachers t ON s.teacher_id = t.id
    LEFT JOIN classes c ON s.class_id = c.id
    $whereSql
    ORDER BY s.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$subjects = $stmt->fetchAll();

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
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-bookmark text-primary me-2"></i><?= __('subjects') ?></h3>
            <p class="text-muted mb-0">Gestion du catalogue des matières et volumes horaires</p>
        </div>
        <a href="/subjects/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> <?= __('add_subject') ?>
        </a>
    </div>

    <!-- Search Card -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/subjects/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-10">
                <input type="text" name="q" class="form-control" placeholder="Rechercher par nom ou code de matière..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-search"></i> <?= __('search') ?></button>
            </div>
        </form>
    </div>

    <!-- Subjects Table -->
    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th><?= __('subject_code') ?></th>
                        <th>Matière</th>
                        <th><?= __('hours_count') ?></th>
                        <th><?= __('responsible_teacher') ?></th>
                        <th>Classe</th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($subjects)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Aucune matière enregistrée.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($subjects as $s): ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($s['code']) ?></span></td>
                                <td class="fw-semibold"><?= sanitize($s['name']) ?></td>
                                <td><span class="badge bg-info bg-opacity-10 text-info fw-bold"><?= $s['hours'] ?> hrs</span></td>
                                <td>
                                    <?php if ($s['teacher_fn']): ?>
                                        <span class="fw-semibold text-dark"><?= sanitize($s['teacher_fn'] . ' ' . $s['teacher_ln']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">Non assigné</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($s['class_name'] ?? 'Toutes') ?></td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/subjects/edit.php?id=<?= $s['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <a href="/subjects/delete.php?id=<?= $s['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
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
