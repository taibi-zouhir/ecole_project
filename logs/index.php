<?php
// logs/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

// Accès réservé au superadmin uniquement
canAccess('superadmin');

$db = getDB();

// ─── Filtres ──────────────────────────────────────────────────────────────────
$filterModule   = trim($_GET['module']   ?? '');
$filterUser     = trim($_GET['user']     ?? '');
$filterAction   = trim($_GET['action']   ?? '');
$filterDateFrom = trim($_GET['date_from'] ?? '');
$filterDateTo   = trim($_GET['date_to']   ?? '');
$page           = max(1, (int)($_GET['page'] ?? 1));
$perPage        = 25;
$offset         = ($page - 1) * $perPage;

// ─── Construire la requête avec filtres ───────────────────────────────────────
$whereClauses = [];
$params = [];

if ($filterModule) {
    $whereClauses[] = "module = :module";
    $params[':module'] = $filterModule;
}
if ($filterUser) {
    $whereClauses[] = "(admin_username LIKE :user OR admin_name LIKE :user2)";
    $params[':user']  = "%$filterUser%";
    $params[':user2'] = "%$filterUser%";
}
if ($filterAction) {
    $whereClauses[] = "action = :action";
    $params[':action'] = $filterAction;
}
if ($filterDateFrom) {
    $whereClauses[] = "DATE(created_at) >= :date_from";
    $params[':date_from'] = $filterDateFrom;
}
if ($filterDateTo) {
    $whereClauses[] = "DATE(created_at) <= :date_to";
    $params[':date_to'] = $filterDateTo;
}

$whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Total count for pagination
$stmtCount = $db->prepare("SELECT COUNT(*) FROM activity_logs $whereSQL");
$stmtCount->execute($params);
$totalRecords = (int)$stmtCount->fetchColumn();
$totalPages   = max(1, ceil($totalRecords / $perPage));

// Fetch records
$stmtLogs = $db->prepare("SELECT * FROM activity_logs $whereSQL ORDER BY id DESC LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) {
    $stmtLogs->bindValue($k, $v);
}
$stmtLogs->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmtLogs->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtLogs->execute();
$logs = $stmtLogs->fetchAll();

// ─── Modules distincts pour le filtre ────────────────────────────────────────
$modules = $db->query("SELECT DISTINCT module FROM activity_logs ORDER BY module ASC")->fetchAll(PDO::FETCH_COLUMN);
$actions = $db->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC")->fetchAll(PDO::FETCH_COLUMN);

// ─── Statistiques rapides ─────────────────────────────────────────────────────
$todayCount  = $db->query("SELECT COUNT(*) FROM activity_logs WHERE DATE(created_at) = DATE('now')")->fetchColumn();
$weekCount   = $db->query("SELECT COUNT(*) FROM activity_logs WHERE created_at >= DATE('now', '-7 days')")->fetchColumn();
$totalCount  = $db->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
$usersActive = $db->query("SELECT COUNT(DISTINCT admin_username) FROM activity_logs WHERE created_at >= DATE('now', '-7 days')")->fetchColumn();

// ─── Labels et couleurs pour les actions ─────────────────────────────────────
function getActionBadge(string $action): array {
    return match($action) {
        'login'  => ['class' => 'bg-success', 'icon' => 'bi-box-arrow-in-right', 'label' => 'Connexion'],
        'logout' => ['class' => 'bg-secondary', 'icon' => 'bi-box-arrow-right', 'label' => 'Déconnexion'],
        'create' => ['class' => 'bg-primary', 'icon' => 'bi-plus-circle', 'label' => 'Création'],
        'update' => ['class' => 'bg-warning text-dark', 'icon' => 'bi-pencil', 'label' => 'Modification'],
        'delete' => ['class' => 'bg-danger', 'icon' => 'bi-trash', 'label' => 'Suppression'],
        'view'   => ['class' => 'bg-info', 'icon' => 'bi-eye', 'label' => 'Consultation'],
        default  => ['class' => 'bg-secondary', 'icon' => 'bi-activity', 'label' => ucfirst($action)],
    };
}

function getModuleIcon(string $module): string {
    return match($module) {
        'students'    => 'bi-people',
        'teachers'    => 'bi-person-badge',
        'payments'    => 'bi-cash-stack',
        'enrollments' => 'bi-card-checklist',
        'auth'        => 'bi-shield-lock',
        'attendance'  => 'bi-calendar-check',
        'classes'     => 'bi-building',
        'transport'   => 'bi-bus-front',
        'insurance'   => 'bi-shield-check',
        'settings'    => 'bi-gear',
        'registration'=> 'bi-person-plus',
        default       => 'bi-activity',
    };
}

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-journal-text text-warning me-2"></i>Journal d'activités</h3>
            <p class="text-muted mb-0">Traçabilité complète de toutes les opérations par utilisateur</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/logs/index.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser
            </a>
        </div>
    </div>

    <!-- KPI rapides -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-success bg-opacity-10 text-success rounded-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0">
                        <i class="bi bi-calendar-day fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1"><?= number_format($todayCount) ?></div>
                        <small class="text-muted">Aujourd'hui</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0">
                        <i class="bi bi-calendar-week fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1"><?= number_format($weekCount) ?></div>
                        <small class="text-muted">7 derniers jours</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-warning bg-opacity-10 text-warning rounded-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0">
                        <i class="bi bi-stack fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1"><?= number_format($totalCount) ?></div>
                        <small class="text-muted">Total opérations</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="bg-info bg-opacity-10 text-info rounded-3 d-flex align-items-center justify-content-center" style="width:48px;height:48px;flex-shrink:0">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                    <div>
                        <div class="fw-bold fs-4 lh-1"><?= number_format($usersActive) ?></div>
                        <small class="text-muted">Utilisateurs actifs (7j)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres -->
    <div class="card card-saas border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form method="GET" action="/logs/index.php" class="row g-2 align-items-end">
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Module</label>
                    <select name="module" class="form-select form-select-sm">
                        <option value="">Tous les modules</option>
                        <?php foreach ($modules as $mod): ?>
                            <option value="<?= sanitize($mod) ?>" <?= $filterModule === $mod ? 'selected' : '' ?>>
                                <?= sanitize(ucfirst($mod)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Action</label>
                    <select name="action" class="form-select form-select-sm">
                        <option value="">Toutes les actions</option>
                        <?php foreach ($actions as $act): ?>
                            <option value="<?= sanitize($act) ?>" <?= $filterAction === $act ? 'selected' : '' ?>>
                                <?= sanitize(ucfirst($act)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Utilisateur</label>
                    <input type="text" name="user" class="form-control form-control-sm" value="<?= sanitize($filterUser) ?>" placeholder="Nom ou login…">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Date début</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="<?= sanitize($filterDateFrom) ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Date fin</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="<?= sanitize($filterDateTo) ?>">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i>Filtrer
                    </button>
                    <a href="/logs/index.php" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tableau des logs -->
    <div class="card card-saas border-0 shadow-sm">
        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3 px-4">
            <h6 class="fw-bold mb-0">
                <i class="bi bi-list-ul me-2 text-warning"></i>
                <?= number_format($totalRecords) ?> entrée(s) trouvée(s)
            </h6>
            <small class="text-muted">Page <?= $page ?> / <?= $totalPages ?></small>
        </div>
        <div class="table-responsive">
            <table class="table table-saas align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:50px">#</th>
                        <th>Date & Heure</th>
                        <th>Utilisateur</th>
                        <th>Rôle</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-25"></i>
                                Aucune entrée dans le journal pour ces critères.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): 
                            $badge = getActionBadge($log['action']);
                            $moduleIcon = getModuleIcon($log['module']);
                        ?>
                        <tr>
                            <td><small class="text-muted"><?= $log['id'] ?></small></td>
                            <td>
                                <div class="fw-semibold" style="font-size:0.83rem;">
                                    <?= date('d/m/Y', strtotime($log['created_at'])) ?>
                                </div>
                                <small class="text-muted"><?= date('H:i:s', strtotime($log['created_at'])) ?></small>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= sanitize($log['admin_name']) ?></div>
                                <small class="text-muted">@<?= sanitize($log['admin_username']) ?></small>
                            </td>
                            <td>
                                <span class="badge <?= $log['admin_role'] === 'superadmin' ? 'bg-danger' : 'bg-info' ?> bg-opacity-90" style="font-size:0.68rem;">
                                    <?= $log['admin_role'] === 'superadmin' ? 'Super Admin' : 'Administratif' ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= $badge['class'] ?> d-inline-flex align-items-center gap-1">
                                    <i class="bi <?= $badge['icon'] ?>"></i>
                                    <?= $badge['label'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="d-flex align-items-center gap-1 text-muted" style="font-size:0.83rem;">
                                    <i class="bi <?= $moduleIcon ?>"></i>
                                    <?= sanitize(ucfirst($log['module'])) ?>
                                </span>
                            </td>
                            <td style="max-width: 280px;">
                                <small class="text-muted" title="<?= sanitize($log['description']) ?>">
                                    <?= sanitize(mb_strimwidth($log['description'] ?? '', 0, 80, '…')) ?>
                                </small>
                            </td>
                            <td>
                                <small class="text-muted font-monospace"><?= sanitize($log['ip_address'] ?? '-') ?></small>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top d-flex justify-content-center py-3">
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                    <?php endif; ?>

                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
