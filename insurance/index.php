<?php
// insurance/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// Filters
$search       = trim($_GET['q'] ?? '');
$filterClass  = trim($_GET['class_id'] ?? '');
$filterYear   = trim($_GET['year'] ?? '');
$filterStatus = trim($_GET['status'] ?? '');

// Fetch classes for filter dropdown
$classes = $db->query("SELECT id, name FROM classes ORDER BY name ASC")->fetchAll();

// Fetch academic years present in insurance_payments
$years = $db->query("SELECT DISTINCT academic_year FROM insurance_payments ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);

// Build WHERE clause
$where  = [];
$params = [];

if ($search !== '') {
    $where[] = "(s.first_name LIKE :q OR s.last_name LIKE :q OR s.matricule LIKE :q OR ip.receipt_no LIKE :q)";
    $params[':q'] = "%$search%";
}
if ($filterClass !== '') {
    $where[] = "s.class_id = :cls";
    $params[':cls'] = $filterClass;
}
if ($filterYear !== '') {
    $where[] = "ip.academic_year = :yr";
    $params[':yr'] = $filterYear;
}
if ($filterStatus !== '') {
    $where[] = "ip.status = :st";
    $params[':st'] = $filterStatus;
}

$whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "
    SELECT ip.*, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM insurance_payments ip
    JOIN students s ON ip.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    $whereSql
    ORDER BY ip.id DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Summary stats (same filters)
$sqlStats = "
    SELECT
        COALESCE(SUM(ip.paid_amount), 0)                               as total_paid,
        COALESCE(SUM(ip.insurance_amount - ip.paid_amount), 0)         as total_remaining,
        COUNT(CASE WHEN ip.status = 'paid' THEN 1 END)                 as count_paid,
        COUNT(CASE WHEN ip.status = 'unpaid' THEN 1 END)               as count_unpaid,
        COUNT(CASE WHEN ip.status = 'partial' THEN 1 END)              as count_partial,
        COUNT(*)                                                        as total_count
    FROM insurance_payments ip
    JOIN students s ON ip.student_id = s.id
    LEFT JOIN classes c ON s.class_id = c.id
    $whereSql
";
$stmtStats = $db->prepare($sqlStats);
$stmtStats->execute($params);
$stats = $stmtStats->fetch();

$flash = getFlash();

// Helper label
function statusLabel(string $status): string {
    return match($status) {
        'paid'    => '<span class="badge bg-success">✓ Payée</span>',
        'unpaid'  => '<span class="badge bg-danger">✗ Non payée</span>',
        'partial' => '<span class="badge bg-warning text-dark">⚡ Partiellement payée</span>',
        default   => '<span class="badge bg-secondary">' . htmlspecialchars($status) . '</span>',
    };
}
function paymentModeLabel(string $mode): string {
    return match($mode) {
        'cash'     => '💵 Espèces',
        'transfer' => '🏦 Virement',
        'check'    => '📋 Chèque',
        'other'    => '🔄 Autre',
        default    => htmlspecialchars($mode),
    };
}
?>

<main id="main-content">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-shield-check text-primary me-2"></i>Assurances Scolaires</h3>
            <p class="text-muted mb-0">Gestion et suivi des paiements d'assurance scolaire</p>
        </div>
        <a href="/insurance/create.php" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i> Nouvelle Assurance
        </a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-4 border-success">
                <div class="text-success fw-bold fs-4"><?= number_format($stats['total_paid'], 2) ?> <?= CURRENCY ?></div>
                <div class="text-muted small">Total Payé</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-4 border-danger">
                <div class="text-danger fw-bold fs-4"><?= number_format($stats['total_remaining'], 2) ?> <?= CURRENCY ?></div>
                <div class="text-muted small">Total Restant</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-4 border-primary">
                <div class="text-primary fw-bold fs-4"><?= $stats['count_paid'] ?></div>
                <div class="text-muted small">Élèves Assurés (Payé)</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas p-3 text-center border-start border-4 border-warning">
                <div class="text-warning fw-bold fs-4"><?= $stats['total_count'] ?></div>
                <div class="text-muted small">Total Enregistrements</div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card card-saas p-3 mb-4">
        <form method="GET" action="/insurance/index.php" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label fw-semibold small mb-1">Rechercher un élève</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Nom, matricule, référence..."
                        value="<?= sanitize($search) ?>">
                </div>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-semibold small mb-1">Filtrer par Classe</label>
                <select name="class_id" class="form-select">
                    <option value="">-- Toutes les classes --</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($filterClass == $cl['id']) ? 'selected' : '' ?>>
                            <?= sanitize($cl['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label fw-semibold small mb-1">Année Scolaire</label>
                <select name="year" class="form-select">
                    <option value="">-- Toutes --</option>
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= sanitize($yr) ?>" <?= ($filterYear === $yr) ? 'selected' : '' ?>>
                            <?= sanitize($yr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label fw-semibold small mb-1">Statut</label>
                <select name="status" class="form-select">
                    <option value="">-- Tous les statuts --</option>
                    <option value="paid"    <?= ($filterStatus === 'paid')    ? 'selected' : '' ?>>✓ Payée</option>
                    <option value="unpaid"  <?= ($filterStatus === 'unpaid')  ? 'selected' : '' ?>>✗ Non payée</option>
                    <option value="partial" <?= ($filterStatus === 'partial') ? 'selected' : '' ?>>⚡ Partiellement payée</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Filtrer</button>
                <a href="/insurance/index.php" class="btn btn-outline-secondary" title="Réinitialiser"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>

    <!-- Stats Pills -->
    <div class="d-flex gap-2 flex-wrap mb-3">
        <span class="badge bg-success-subtle text-success border border-success px-3 py-2">
            <i class="bi bi-check-circle me-1"></i> Payées: <?= $stats['count_paid'] ?>
        </span>
        <span class="badge bg-danger-subtle text-danger border border-danger px-3 py-2">
            <i class="bi bi-x-circle me-1"></i> Non payées: <?= $stats['count_unpaid'] ?>
        </span>
        <span class="badge bg-warning-subtle text-warning border border-warning px-3 py-2">
            <i class="bi bi-exclamation-circle me-1"></i> Partielles: <?= $stats['count_partial'] ?>
        </span>
    </div>

    <!-- Table -->
    <div class="card card-saas">
        <?php if (empty($records)): ?>
            <div class="text-center py-5">
                <i class="bi bi-shield-slash fs-1 text-muted"></i>
                <p class="text-muted mt-3">Aucun enregistrement d'assurance trouvé.</p>
                <a href="/insurance/create.php" class="btn btn-primary">
                    <i class="bi bi-plus me-1"></i> Enregistrer la première assurance
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Élève</th>
                            <th>Classe</th>
                            <th>Année</th>
                            <th>Montant</th>
                            <th>Payé</th>
                            <th>Reste</th>
                            <th>Statut</th>
                            <th>Mode</th>
                            <th>Date Paiement</th>
                            <th>Validité</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($records as $rec): ?>
                        <tr>
                            <td class="text-muted small"><?= $rec['id'] ?></td>
                            <td>
                                <div class="fw-semibold"><?= sanitize($rec['first_name'] . ' ' . $rec['last_name']) ?></div>
                                <div class="text-muted small"><?= sanitize($rec['matricule']) ?></div>
                            </td>
                            <td class="small"><?= sanitize($rec['class_name'] ?? '—') ?></td>
                            <td class="small"><?= sanitize($rec['academic_year']) ?></td>
                            <td class="fw-semibold"><?= number_format($rec['insurance_amount'], 2) ?> <?= CURRENCY ?></td>
                            <td class="text-success fw-semibold"><?= number_format($rec['paid_amount'], 2) ?> <?= CURRENCY ?></td>
                            <td class="text-danger fw-semibold">
                                <?= number_format(max(0, $rec['insurance_amount'] - $rec['paid_amount']), 2) ?> <?= CURRENCY ?>
                            </td>
                            <td><?= statusLabel($rec['status']) ?></td>
                            <td class="small"><?= paymentModeLabel($rec['payment_mode']) ?></td>
                            <td class="small"><?= $rec['payment_date'] ? date('d/m/Y', strtotime($rec['payment_date'])) : '—' ?></td>
                            <td>
                                <?php if ($rec['is_valid']): ?>
                                    <span class="badge bg-success"><i class="bi bi-shield-check me-1"></i>Valide</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><i class="bi bi-shield-x me-1"></i>Non valide</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <!-- View details toggle -->
                                    <button class="btn btn-sm btn-outline-info" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#detail-<?= $rec['id'] ?>"
                                        title="Voir détails">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="/insurance/edit.php?id=<?= $rec['id'] ?>" class="btn btn-sm btn-outline-warning" title="Modifier">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                        title="Supprimer"
                                        onclick="confirmDelete(<?= $rec['id'] ?>, '<?= sanitize(addslashes($rec['first_name'] . ' ' . $rec['last_name'])) ?>')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <!-- Collapsible detail row -->
                        <tr class="collapse" id="detail-<?= $rec['id'] ?>">
                            <td colspan="12" class="bg-light">
                                <div class="row g-3 p-2">
                                    <div class="col-md-4">
                                        <strong>Référence :</strong> <?= sanitize($rec['receipt_no'] ?: '—') ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Enregistré le :</strong> <?= date('d/m/Y H:i', strtotime($rec['created_at'])) ?>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Remarque :</strong> <?= sanitize($rec['notes'] ?: '—') ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td colspan="4" class="text-end">TOTAL</td>
                            <td><?= number_format(array_sum(array_column($records, 'insurance_amount')), 2) ?> <?= CURRENCY ?></td>
                            <td class="text-success"><?= number_format(array_sum(array_column($records, 'paid_amount')), 2) ?> <?= CURRENCY ?></td>
                            <td class="text-danger">
                                <?= number_format(array_sum(array_map(fn($r) => max(0, $r['insurance_amount'] - $r['paid_amount']), $records)), 2) ?> <?= CURRENCY ?>
                            </td>
                            <td colspan="5"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Confirmer la suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                Êtes-vous sûr de vouloir supprimer l'assurance de <strong id="deleteStudentName"></strong> ?
                Cette action est irréversible.
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
                <a href="#" id="deleteConfirmBtn" class="btn btn-danger">
                    <i class="bi bi-trash me-1"></i> Supprimer
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteStudentName').textContent = name;
    document.getElementById('deleteConfirmBtn').href = '/insurance/delete.php?id=' + id;
    new bootstrap.Modal(document.getElementById('deleteModal')).show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
