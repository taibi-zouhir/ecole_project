<?php
// teachers/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(first_name LIKE :q OR last_name LIKE :q OR cin LIKE :q OR specialty LIKE :q)";
    $params[':q'] = "%$search%";
}

if ($status !== '') {
    $where[] = "status = :st";
    $params[':st'] = $status;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $db->prepare("SELECT * FROM teachers $whereSql ORDER BY id DESC");
$stmt->execute($params);
$teachers = $stmt->fetchAll();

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
            <h3 class="fw-bold mb-1"><i class="bi bi-person-badge text-purple me-2"></i><?= __('teachers') ?></h3>
            <p class="text-muted mb-0">Gestion du corps enseignant et des spécialités</p>
        </div>
        <a href="/teachers/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus me-1"></i> <?= __('add_teacher') ?>
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/teachers/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Rechercher par nom, spécialité, CIN..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-4">
                <select name="status" class="form-select">
                    <option value="">-- Tout les statuts --</option>
                    <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>><?= __('active') ?></option>
                    <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>><?= __('inactive') ?></option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-filter"></i> <?= __('filter') ?></button>
                <a href="/teachers/index.php" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Table Card -->
    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th><?= __('full_name') ?></th>
                        <th><?= __('cin') ?></th>
                        <th><?= __('specialty') ?></th>
                        <th><?= __('phone') ?></th>
                        <th><?= __('salary') ?></th>
                        <th><?= __('status') ?></th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($teachers)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Aucun professeur trouvé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($teachers as $t): ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a href="/teachers/view.php?id=<?= $t['id'] ?>" class="text-decoration-none text-dark">
                                        <?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($t['cin'] ?? '-') ?></td>
                                <td><span class="badge bg-purple bg-opacity-10 text-purple fw-bold" style="color: #6d28d9;"><?= sanitize($t['specialty'] ?? '-') ?></span></td>
                                <td><?= sanitize($t['phone'] ?? '-') ?></td>
                                <td class="fw-bold text-dark"><?= formatMoney($t['salary']) ?></td>
                                <td>
                                    <span class="badge <?= ($t['status'] === 'active') ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= __($t['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/teachers/view.php?id=<?= $t['id'] ?>" class="btn btn-light border" title="<?= __('view') ?>"><i class="bi bi-eye"></i></a>
                                        <a href="/teachers/edit.php?id=<?= $t['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <?php if ($t['status'] === 'active'): ?>
                                            <a href="/includes/toggle_status.php?type=teacher&id=<?= $t['id'] ?>" class="btn btn-light border text-warning" title="Désactiver" onclick="return confirm('Voulez-vous vraiment désactiver ce professeur ?');"><i class="bi bi-person-x"></i></a>
                                        <?php else: ?>
                                            <a href="/includes/toggle_status.php?type=teacher&id=<?= $t['id'] ?>" class="btn btn-light border text-success" title="Activer"><i class="bi bi-person-check"></i></a>
                                        <?php endif; ?>
                                        <a href="/teachers/delete.php?id=<?= $t['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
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
