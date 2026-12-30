<?php
// modules/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');

$whereSql = '';
$params = [];

if ($search !== '') {
    $whereSql = "WHERE (m.name LIKE :q OR m.code LIKE :q)";
    $params[':q'] = "%$search%";
}

$sql = "SELECT * FROM modules m $whereSql ORDER BY m.id DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$modules = $stmt->fetchAll();

// For each module, fetch attached subjects
foreach ($modules as &$mod) {
    $stmtSub = $db->prepare("
        SELECT s.name 
        FROM subjects s 
        JOIN module_subjects ms ON s.id = ms.subject_id 
        WHERE ms.module_id = :mid
    ");
    $stmtSub->execute([':mid' => $mod['id']]);
    $mod['subjects'] = $stmtSub->fetchAll(PDO::FETCH_COLUMN);
}
unset($mod);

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
            <h3 class="fw-bold mb-1"><i class="bi bi-collection text-primary me-2"></i><?= __('modules') ?></h3>
            <p class="text-muted mb-0">Regroupement des matières pédagogiques par unités d'enseignement / modules</p>
        </div>
        <a href="/modules/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-plus-lg me-1"></i> <?= __('add_module') ?>
        </a>
    </div>

    <!-- Search Card -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/modules/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-10">
                <input type="text" name="q" class="form-control" placeholder="Rechercher un module par nom ou code..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-search"></i> <?= __('search') ?></button>
            </div>
        </form>
    </div>

    <!-- Modules Table -->
    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th><?= __('module_code') ?></th>
                        <th>Nom du Module</th>
                        <th><?= __('semester') ?></th>
                        <th><?= __('hours_count') ?></th>
                        <th><?= __('associated_subjects') ?></th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($modules)): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">Aucun module créé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($modules as $m): ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($m['code']) ?></span></td>
                                <td class="fw-semibold"><?= sanitize($m['name']) ?></td>
                                <td><span class="badge bg-secondary"><?= sanitize($m['semester'] ?? 'S1') ?></span></td>
                                <td><?= $m['hours'] ?> hrs</td>
                                <td>
                                    <?php if (empty($m['subjects'])): ?>
                                        <span class="text-muted small">Aucune matière</span>
                                    <?php else: ?>
                                        <?php foreach ($m['subjects'] as $subName): ?>
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info-subtle me-1 mb-1">
                                                <?= sanitize($subName) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/modules/edit.php?id=<?= $m['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <a href="/modules/delete.php?id=<?= $m['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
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
