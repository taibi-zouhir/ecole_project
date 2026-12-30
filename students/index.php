<?php
// students/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$search = trim($_GET['q'] ?? '');
$classId = trim($_GET['class_id'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$offset = ($page - 1) * $limit;

// Fetch Classes for Filter Dropdown
$stmtClasses = $db->query("SELECT id, name FROM classes ORDER BY name ASC");
$classList = $stmtClasses->fetchAll();

// Build Query
$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(st.first_name LIKE :q OR st.last_name LIKE :q OR st.matricule LIKE :q OR st.cin LIKE :q)";
    $params[':q'] = "%$search%";
}

if ($classId !== '') {
    $where[] = "st.class_id = :cid";
    $params[':cid'] = $classId;
}

if ($status !== '') {
    $where[] = "st.status = :st";
    $params[':st'] = $status;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count Total
$countSql = "SELECT COUNT(*) FROM students st $whereSql";
$stmtCount = $db->prepare($countSql);
$stmtCount->execute($params);
$totalRecords = $stmtCount->fetchColumn();
$totalPages = ceil($totalRecords / $limit);

// Fetch Data
$sql = "
    SELECT st.*, cl.name as class_name, lv.name as level_name
    FROM students st
    LEFT JOIN classes cl ON st.class_id = cl.id
    LEFT JOIN levels lv ON st.level_id = lv.id
    $whereSql
    ORDER BY st.id DESC
    LIMIT $limit OFFSET $offset
";
$stmtData = $db->prepare($sql);
$stmtData->execute($params);
$students = $stmtData->fetchAll();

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
            <h3 class="fw-bold mb-1"><i class="bi bi-mortarboard text-primary me-2"></i><?= __('students') ?></h3>
            <p class="text-muted mb-0">Gestion du répertoire complet des étudiants de l'établissement</p>
        </div>
        <a href="/students/create.php" class="btn btn-primary shadow-sm">
            <i class="bi bi-person-plus me-1"></i> <?= __('add_student') ?>
        </a>
    </div>

    <!-- Filters Card -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/students/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-4">
                <input type="text" name="q" class="form-control" placeholder="<?= __('search_placeholder') ?>" value="<?= sanitize($search) ?>">
            </div>
            <div class="col-12 col-md-3">
                <select name="class_id" class="form-select">
                    <option value=""><?= __('select_class') ?></option>
                    <?php foreach ($classList as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($classId == $cl['id']) ? 'selected' : '' ?>><?= sanitize($cl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <select name="status" class="form-select">
                    <option value="">-- Tout les statuts --</option>
                    <option value="active" <?= ($status === 'active') ? 'selected' : '' ?>><?= __('active') ?></option>
                    <option value="inactive" <?= ($status === 'inactive') ? 'selected' : '' ?>><?= __('inactive') ?></option>
                    <option value="graduated" <?= ($status === 'graduated') ? 'selected' : '' ?>><?= __('graduated') ?></option>
                    <option value="dropped" <?= ($status === 'dropped') ? 'selected' : '' ?>><?= __('dropped') ?></option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-filter"></i> <?= __('filter') ?></button>
                <a href="/students/index.php" class="btn btn-light border"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>

    <!-- Students Table -->
    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-saas align-middle">
                <thead>
                    <tr>
                        <th><?= __('matricule') ?></th>
                        <th><?= __('full_name') ?></th>
                        <th><?= __('cin') ?></th>
                        <th>Niveau</th>
                        <th><?= __('assigned_class') ?></th>
                        <th><?= __('phone') ?></th>
                        <th><?= __('status') ?></th>
                        <th><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Aucun étudiant trouvé.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $st): ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($st['matricule']) ?></span></td>
                                <td class="fw-semibold">
                                    <a href="/students/view.php?id=<?= $st['id'] ?>" class="text-decoration-none text-dark">
                                        <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?>
                                    </a>
                                </td>
                                <td><?= sanitize($st['cin'] ?? '-') ?></td>
                                <td><span class="badge bg-secondary bg-opacity-10 text-secondary"><?= sanitize($st['level_name'] ?? '-') ?></span></td>
                                <td>
                                    <?php if ($st['class_name']): ?>
                                        <span class="badge bg-info bg-opacity-10 text-info"><?= sanitize($st['class_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= sanitize($st['phone'] ?? '-') ?></td>
                                <td>
                                    <?php
                                    $statusBadge = [
                                        'active' => 'bg-success',
                                        'inactive' => 'bg-secondary',
                                        'graduated' => 'bg-primary',
                                        'dropped' => 'bg-danger'
                                    ];
                                    $bg = $statusBadge[$st['status']] ?? 'bg-secondary';
                                    ?>
                                    <span class="badge <?= $bg ?>"><?= __($st['status']) ?></span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="/students/view.php?id=<?= $st['id'] ?>" class="btn btn-light border" title="<?= __('view') ?>"><i class="bi bi-eye"></i></a>
                                        <a href="/payments/student_finance.php?student_id=<?= $st['id'] ?>" class="btn btn-light border text-success" title="Finance"><i class="bi bi-cash-coin"></i></a>
                                        <a href="/students/edit.php?id=<?= $st['id'] ?>" class="btn btn-light border" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <?php if ($st['status'] === 'active'): ?>
                                            <a href="/includes/toggle_status.php?type=student&id=<?= $st['id'] ?>" class="btn btn-light border text-warning" title="Désactiver" onclick="return confirm('Voulez-vous vraiment désactiver cet étudiant ?');"><i class="bi bi-person-x"></i></a>
                                        <?php else: ?>
                                            <a href="/includes/toggle_status.php?type=student&id=<?= $st['id'] ?>" class="btn btn-light border text-success" title="Activer"><i class="bi bi-person-check"></i></a>
                                        <?php endif; ?>
                                        <a href="/students/delete.php?id=<?= $st['id'] ?>" class="btn btn-light border text-danger btn-confirm-delete" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination pagination-sm justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>&class_id=<?= urlencode($classId) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
