<?php
// transport/index.php - Page d'accueil du module Transport
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// --- Statistiques globales ---
$totalLines   = (int)$db->query("SELECT COUNT(*) FROM transport_lines WHERE status = 'active'")->fetchColumn();
$totalStudents = (int)$db->query("SELECT COUNT(*) FROM student_transport WHERE status = 'active' AND uses_transport = 1")->fetchColumn();
$totalPaid    = (float)$db->query("SELECT COALESCE(SUM(paid_amount),0) FROM transport_payments")->fetchColumn();
$totalDue     = (float)$db->query("SELECT COALESCE(SUM(expected_amount),0) FROM transport_payments")->fetchColumn();
$totalUnpaid  = max(0, $totalDue - $totalPaid);

// Lignes avec compteur d'étudiants
$lines = $db->query("
    SELECT l.*, 
           (SELECT COUNT(*) FROM student_transport st WHERE st.transport_line_id = l.id AND st.status = 'active' AND st.uses_transport = 1) as students_count,
           (SELECT COALESCE(SUM(tp.paid_amount),0) FROM transport_payments tp 
            JOIN student_transport st2 ON tp.student_transport_id = st2.id 
            WHERE st2.transport_line_id = l.id) as total_paid,
           (SELECT COALESCE(SUM(tp.expected_amount),0) FROM transport_payments tp 
            JOIN student_transport st2 ON tp.student_transport_id = st2.id 
            WHERE st2.transport_line_id = l.id) as total_expected
    FROM transport_lines l
    ORDER BY l.name
")->fetchAll();

// Derniers paiements transport
$recentPayments = $db->query("
    SELECT tp.*, s.first_name, s.last_name, l.name as line_name
    FROM transport_payments tp
    JOIN students s ON tp.student_id = s.id
    JOIN student_transport st ON tp.student_transport_id = st.id
    LEFT JOIN transport_lines l ON st.transport_line_id = l.id
    WHERE tp.status = 'paid'
    ORDER BY tp.payment_date DESC
    LIMIT 5
")->fetchAll();

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark"><i class="bi bi-bus-front text-primary me-2"></i>Transport Scolaire</h3>
            <p class="text-muted mb-0">Gestion complète des lignes, des étudiants et des paiements du transport.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/transport/lines/create.php" class="btn btn-outline-primary shadow-sm">
                <i class="bi bi-geo-alt me-1"></i> Nouvelle Ligne
            </a>
            <a href="/transport/students/assign.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-person-plus me-1"></i> Affecter Étudiant
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/transport/index.php">
                <i class="bi bi-speedometer2 me-1"></i> Vue Générale
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/lines/index.php">
                <i class="bi bi-geo-alt me-1"></i> Lignes de Transport
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/students/index.php">
                <i class="bi bi-people me-1"></i> Étudiants Inscrits
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/transport/payments/index.php">
                <i class="bi bi-cash-stack me-1"></i> Paiements
            </a>
        </li>
    </ul>

    <!-- Statistiques -->
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary rounded-3 d-flex align-items-center justify-content-center" style="width:52px;height:52px;font-size:1.5rem;">
                        <i class="bi bi-geo-alt-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Lignes actives</div>
                        <div class="fw-bold fs-4"><?= $totalLines ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success bg-opacity-10 text-success rounded-3 d-flex align-items-center justify-content-center" style="width:52px;height:52px;font-size:1.5rem;">
                        <i class="bi bi-people-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Étudiants inscrits</div>
                        <div class="fw-bold fs-4"><?= $totalStudents ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning rounded-3 d-flex align-items-center justify-content-center" style="width:52px;height:52px;font-size:1.5rem;">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Total encaissé</div>
                        <div class="fw-bold fs-5 text-success"><?= formatMoney($totalPaid) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card card-saas border-0 shadow-sm h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-danger bg-opacity-10 text-danger rounded-3 d-flex align-items-center justify-content-center" style="width:52px;height:52px;font-size:1.5rem;">
                        <i class="bi bi-exclamation-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small">Reste à payer</div>
                        <div class="fw-bold fs-5 text-danger"><?= formatMoney($totalUnpaid) ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Lignes de Transport -->
        <div class="col-12 col-lg-8">
            <div class="card card-saas shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="fw-bold mb-0"><i class="bi bi-geo-alt text-primary me-2"></i>Lignes de Transport</h5>
                    <a href="/transport/lines/create.php" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i> Nouvelle</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($lines)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="bi bi-geo-alt display-4 opacity-25 d-block mb-2"></i>
                            <p class="mb-2">Aucune ligne de transport définie.</p>
                            <a href="/transport/lines/create.php" class="btn btn-primary btn-sm">Créer la première ligne</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-saas align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Ligne</th>
                                        <th>Départ → Arrêts</th>
                                        <th class="text-center">Élèves</th>
                                        <th>Tarif / mois</th>
                                        <th>Encaissé</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lines as $l): 
                                        $pctPaid = $l['total_expected'] > 0 ? round(($l['total_paid'] / $l['total_expected']) * 100) : 0;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;">
                                                    <i class="bi bi-bus-front"></i>
                                                </span>
                                                <span class="fw-bold text-dark"><?= sanitize($l['name']) ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <i class="bi bi-dot text-primary"></i><?= sanitize($l['departure_point']) ?>
                                                <?php if ($l['stops']): ?>
                                                    → <?= sanitize($l['stops']) ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary rounded-pill"><?= $l['students_count'] ?></span>
                                        </td>
                                        <td class="fw-bold text-success"><?= formatMoney($l['monthly_fee']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="progress flex-grow-1" style="height:6px; min-width:60px;">
                                                    <div class="progress-bar bg-success" style="width:<?= $pctPaid ?>%"></div>
                                                </div>
                                                <small class="text-muted"><?= $pctPaid ?>%</small>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($l['status'] === 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="/transport/lines/edit.php?id=<?= $l['id'] ?>" class="btn btn-sm btn-light border" title="Modifier"><i class="bi bi-pencil text-primary"></i></a>
                                                <form method="POST" action="/transport/lines/delete.php" onsubmit="return confirm('Supprimer cette ligne ?');" class="m-0 p-0">
                                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-light border" title="Supprimer"><i class="bi bi-trash text-danger"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Derniers paiements -->
        <div class="col-12 col-lg-4">
            <div class="card card-saas shadow-sm border-0 h-100">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="fw-bold mb-0"><i class="bi bi-clock-history text-success me-2"></i>Derniers Paiements</h5>
                    <a href="/transport/payments/index.php" class="btn btn-sm btn-outline-secondary">Voir tout</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentPayments)): ?>
                        <div class="p-4 text-center text-muted">
                            <i class="bi bi-cash display-4 opacity-25 d-block mb-2"></i>
                            <p class="mb-0 small">Aucun paiement enregistré.</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recentPayments as $p): ?>
                            <li class="list-group-item px-3 py-2">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-semibold text-dark small"><?= sanitize($p['first_name'] . ' ' . $p['last_name']) ?></div>
                                        <div class="text-muted" style="font-size:0.75rem;">
                                            <i class="bi bi-bus-front me-1 text-info"></i><?= sanitize($p['line_name'] ?? '—') ?> — <?= sanitize($p['month_name']) ?> <?= sanitize($p['month_year']) ?>
                                        </div>
                                    </div>
                                    <span class="badge bg-success fw-bold"><?= formatMoney($p['paid_amount']) ?></span>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
                <div class="card-footer bg-white border-top py-2">
                    <a href="/transport/payments/index.php" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-cash-stack me-1"></i> Gérer tous les paiements
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
