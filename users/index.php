<?php
// users/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

// Accès réservé au superadmin uniquement
canAccess('superadmin');

$db = getDB();

// Filtres
$search     = trim($_GET['search'] ?? '');
$filterRole = trim($_GET['role'] ?? '');

$whereClauses = [];
$params = [];

if (!empty($search)) {
    $whereClauses[] = "(username LIKE :search OR name LIKE :search2 OR email LIKE :search3)";
    $params[':search']  = "%$search%";
    $params[':search2'] = "%$search%";
    $params[':search3'] = "%$search%";
}

if (!empty($filterRole)) {
    $whereClauses[] = "role = :role";
    $params[':role'] = $filterRole;
}

$whereSQL = $whereClauses ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

$stmt = $db->prepare("SELECT * FROM admins $whereSQL ORDER BY id DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Statistiques rapides
$totalUsers      = $db->query("SELECT COUNT(*) FROM admins")->fetchColumn();
$superAdminCount = $db->query("SELECT COUNT(*) FROM admins WHERE role = 'superadmin'")->fetchColumn();
$adminCount      = $db->query("SELECT COUNT(*) FROM admins WHERE role = 'administratif' OR role IS NULL OR role = ''")->fetchColumn();

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <i class="bi bi-info-circle me-2"></i><?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- En-tête -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">
                <i class="bi bi-people-fill text-primary me-2"></i><?= __('users_management') ?>
            </h3>
            <p class="text-muted mb-0">Gestion et création des comptes d'accès pour les administrateurs et le personnel administratif</p>
        </div>
        <div>
            <a href="/users/create.php" class="btn btn-primary px-3 shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i> <?= __('add_user') ?>
            </a>
        </div>
    </div>

    <!-- Cartes de statistiques -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-md-4">
            <div class="card card-saas p-3 border-start border-primary border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small uppercase font-weight-bold">Total Comptes</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= $totalUsers ?></div>
                    </div>
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 text-primary fs-3">
                        <i class="bi bi-people"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="card card-saas p-3 border-start border-danger border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small uppercase font-weight-bold">Super Administrateurs</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= $superAdminCount ?></div>
                    </div>
                    <div class="rounded-circle bg-danger bg-opacity-10 p-3 text-danger fs-3">
                        <i class="bi bi-shield-lock"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-4">
            <div class="card card-saas p-3 border-start border-info border-4">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small uppercase font-weight-bold">Comptes Administratifs</div>
                        <div class="fs-4 fw-bold text-dark mt-1"><?= $adminCount ?></div>
                    </div>
                    <div class="rounded-circle bg-info bg-opacity-10 p-3 text-info fs-3">
                        <i class="bi bi-person-badge"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres & Recherche -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/users/index.php" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Rechercher par nom, nom d'utilisateur, email..." value="<?= sanitize($search) ?>">
                </div>
            </div>
            <div class="col-12 col-md-4">
                <select name="role" class="form-select">
                    <option value="">-- Tous les rôles --</option>
                    <option value="superadmin" <?= ($filterRole === 'superadmin') ? 'selected' : '' ?>>Super Administrateur</option>
                    <option value="administratif" <?= ($filterRole === 'administratif') ? 'selected' : '' ?>>Administratif</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-secondary w-100"><i class="bi bi-filter me-1"></i> <?= __('filter') ?></button>
                <?php if (!empty($search) || !empty($filterRole)): ?>
                    <a href="/users/index.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle"></i></a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Table des Utilisateurs -->
    <div class="card card-saas overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">ID</th>
                        <th>Utilisateur</th>
                        <th>Nom d'utilisateur</th>
                        <th>Email</th>
                        <th>Rôle</th>
                        <th>Date de Création</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="bi bi-person-x fs-1 d-block mb-2"></i>
                                Aucun utilisateur trouvé.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): ?>
                            <?php 
                                $userRole = $u['role'] ?? 'administratif'; 
                                $isSelf   = ($u['id'] == $_SESSION['admin_id']);
                            ?>
                            <tr>
                                <td class="ps-4 text-muted font-monospace">#<?= $u['id'] ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle bg-primary bg-opacity-10 text-primary fw-bold rounded-circle d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                            <?= strtoupper(mb_substr($u['name'] ?? $u['username'], 0, 1)) ?>
                                        </div>
                                        <div>
                                            <div class="fw-bold text-dark">
                                                <?= sanitize($u['name']) ?>
                                                <?php if ($isSelf): ?>
                                                    <span class="badge bg-secondary ms-1" style="font-size: 0.65rem;">Vous</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><code class="bg-light px-2 py-1 rounded text-primary">@<?= sanitize($u['username']) ?></code></td>
                                <td><?= !empty($u['email']) ? sanitize($u['email']) : '<span class="text-muted small">Non renseigné</span>' ?></td>
                                <td>
                                    <span class="badge <?= getRoleBadgeClass($userRole) ?> px-3 py-1">
                                        <i class="bi bi-shield-<?= ($userRole === 'superadmin') ? 'fill' : 'check' ?> me-1"></i>
                                        <?= getRoleLabel($userRole) ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= formatDate($u['created_at']) ?></td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="/users/edit.php?id=<?= $u['id'] ?>" class="btn btn-outline-primary" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <?php if (!$isSelf && $u['username'] !== 'admin'): ?>
                                            <a href="/users/delete.php?id=<?= $u['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer le compte <?= sanitize($u['username']) ?> ?');" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-outline-secondary" disabled title="Compte protégé">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                        <?php endif; ?>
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
