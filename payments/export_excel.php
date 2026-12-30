<?php
// payments/export_excel.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();

// Fetch filter parameters
$filterLevel     = trim($_GET['level'] ?? '');
$filterClassId   = trim($_GET['class_id'] ?? '');
$filterStudentId = trim($_GET['student_id'] ?? '');
$filterSearch    = trim($_GET['q'] ?? '');
$periodType      = trim($_GET['period_type'] ?? 'all');
$filterDay       = trim($_GET['filter_day'] ?? '');
$filterWeek      = trim($_GET['filter_week'] ?? '');
$filterMonth     = trim($_GET['filter_month'] ?? '');
$dateFrom        = trim($_GET['date_from'] ?? '');
$dateTo          = trim($_GET['date_to'] ?? '');
$category        = trim($_GET['category'] ?? 'all');
$action          = trim($_GET['action'] ?? 'preview');

// Calculate date range based on periodType
$startDate = null;
$endDate = null;
$periodLabel = 'Toutes les dates';

if ($periodType === 'day' && !empty($filterDay)) {
    $startDate = $filterDay;
    $endDate = $filterDay;
    $periodLabel = 'Jour du ' . formatDate($filterDay);
} elseif ($periodType === 'week' && !empty($filterWeek)) {
    // Expected format: YYYY-Www (e.g. 2026-W38)
    if (preg_match('/^(\d{4})-W(\d{2})$/', $filterWeek, $matches)) {
        $year = (int)$matches[1];
        $week = (int)$matches[2];
        $dto = new DateTime();
        $dto->setISODate($year, $week, 1); // Monday
        $startDate = $dto->format('Y-m-d');
        $dto->modify('+6 days'); // Sunday
        $endDate = $dto->format('Y-m-d');
        $periodLabel = 'Semaine ' . $week . ' (' . formatDate($startDate) . ' au ' . formatDate($endDate) . ')';
    }
} elseif ($periodType === 'month' && !empty($filterMonth)) {
    // Expected format: YYYY-MM
    if (preg_match('/^(\d{4})-(\d{2})$/', $filterMonth, $matches)) {
        $year = $matches[1];
        $m = $matches[2];
        $startDate = "$year-$m-01";
        $endDate = date('Y-m-t', strtotime($startDate));
        $periodLabel = 'Mois ' . date('m/Y', strtotime($startDate));
    }
} elseif ($periodType === 'custom') {
    if (!empty($dateFrom) && !empty($dateTo)) {
        $startDate = $dateFrom;
        $endDate = $dateTo;
        $periodLabel = 'Du ' . formatDate($dateFrom) . ' au ' . formatDate($dateTo);
    } elseif (!empty($dateFrom)) {
        $startDate = $dateFrom;
        $periodLabel = 'À partir du ' . formatDate($dateFrom);
    } elseif (!empty($dateTo)) {
        $endDate = $dateTo;
        $periodLabel = 'Jusqu\'au ' . formatDate($dateTo);
    }
}

// ---------------------------------------------------------
// Build SQL Queries for Payments
// ---------------------------------------------------------
$paymentsList = [];

// 1. Formation Payments
if ($category === 'all' || $category === 'formation') {
    $where = [];
    $params = [];

    if (!empty($filterLevel)) {
        $where[] = "(c.level = :level OR (c.level IS NULL AND e.formation = :level))";
        $params[':level'] = $filterLevel;
    }
    if (!empty($filterClassId)) {
        $where[] = "(s.class_id = :class_id OR e.class_id = :class_id)";
        $params[':class_id'] = $filterClassId;
    }
    if (!empty($filterStudentId)) {
        $where[] = "s.id = :student_id";
        $params[':student_id'] = $filterStudentId;
    }
    if (!empty($filterSearch)) {
        $where[] = "(s.first_name LIKE :q OR s.last_name LIKE :q OR s.matricule LIKE :q OR p.receipt_no LIKE :q)";
        $params[':q'] = "%$filterSearch%";
    }
    if ($startDate !== null) {
        $where[] = "p.payment_date >= :sdate";
        $params[':sdate'] = $startDate;
    }
    if ($endDate !== null) {
        $where[] = "p.payment_date <= :edate";
        $params[':edate'] = $endDate;
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sqlForm = "
        SELECT p.id, p.payment_date, p.amount, p.payment_mode, p.receipt_no, p.notes,
               'Formation' as category_label,
               s.id as student_id, s.first_name, s.last_name, s.matricule,
               IFNULL(c.level, e.formation) as level_name,
               IFNULL(c.name, 'Non affecté') as group_name,
               e.id as enrollment_id, e.final_amount
        FROM payments p
        JOIN students s ON p.student_id = s.id
        LEFT JOIN enrollments e ON p.enrollment_id = e.id
        LEFT JOIN classes c ON s.class_id = c.id
        $whereSql
        ORDER BY p.payment_date DESC, p.id DESC
    ";

    $stmt = $db->prepare($sqlForm);
    $stmt->execute($params);
    $resForm = $stmt->fetchAll();

    foreach ($resForm as $row) {
        $paymentsList[] = $row;
    }
}

// 2. Registration Payments
if ($category === 'all' || $category === 'inscription') {
    $where = [];
    $params = [];

    if (!empty($filterLevel)) {
        $where[] = "c.level = :level";
        $params[':level'] = $filterLevel;
    }
    if (!empty($filterClassId)) {
        $where[] = "s.class_id = :class_id";
        $params[':class_id'] = $filterClassId;
    }
    if (!empty($filterStudentId)) {
        $where[] = "s.id = :student_id";
        $params[':student_id'] = $filterStudentId;
    }
    if (!empty($filterSearch)) {
        $where[] = "(s.first_name LIKE :q OR s.last_name LIKE :q OR s.matricule LIKE :q OR r.receipt_no LIKE :q)";
        $params[':q'] = "%$filterSearch%";
    }
    if ($startDate !== null) {
        $where[] = "r.payment_date >= :sdate";
        $params[':sdate'] = $startDate;
    }
    if ($endDate !== null) {
        $where[] = "r.payment_date <= :edate";
        $params[':edate'] = $endDate;
    }
    $where[] = "r.paid_amount > 0";

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sqlReg = "
        SELECT r.id, r.payment_date, r.paid_amount as amount, r.payment_mode, r.receipt_no, r.notes,
               'Inscription' as category_label,
               s.id as student_id, s.first_name, s.last_name, s.matricule,
               IFNULL(c.level, 'Général') as level_name,
               IFNULL(c.name, 'Non affecté') as group_name,
               NULL as enrollment_id, r.final_amount
        FROM registration_fees r
        JOIN students s ON r.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        $whereSql
        ORDER BY r.payment_date DESC, r.id DESC
    ";
    $stmt = $db->prepare($sqlReg);
    $stmt->execute($params);
    $resReg = $stmt->fetchAll();

    foreach ($resReg as $row) {
        $paymentsList[] = $row;
    }
}

// 3. Transport Payments
if ($category === 'all' || $category === 'transport') {
    $where = [];
    $params = [];

    if (!empty($filterLevel)) {
        $where[] = "c.level = :level";
        $params[':level'] = $filterLevel;
    }
    if (!empty($filterClassId)) {
        $where[] = "s.class_id = :class_id";
        $params[':class_id'] = $filterClassId;
    }
    if (!empty($filterStudentId)) {
        $where[] = "s.id = :student_id";
        $params[':student_id'] = $filterStudentId;
    }
    if (!empty($filterSearch)) {
        $where[] = "(s.first_name LIKE :q OR s.last_name LIKE :q OR s.matricule LIKE :q OR tp.receipt_no LIKE :q)";
        $params[':q'] = "%$filterSearch%";
    }
    if ($startDate !== null) {
        $where[] = "tp.payment_date >= :sdate";
        $params[':sdate'] = $startDate;
    }
    if ($endDate !== null) {
        $where[] = "tp.payment_date <= :edate";
        $params[':edate'] = $endDate;
    }
    $where[] = "tp.paid_amount > 0";

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sqlTrans = "
        SELECT tp.id, tp.payment_date, tp.paid_amount as amount, tp.payment_mode, tp.receipt_no, tp.notes,
               'Transport' as category_label,
               s.id as student_id, s.first_name, s.last_name, s.matricule,
               IFNULL(c.level, 'Général') as level_name,
               IFNULL(c.name, 'Non affecté') as group_name,
               NULL as enrollment_id, tp.expected_amount as final_amount
        FROM transport_payments tp
        JOIN students s ON tp.student_id = s.id
        LEFT JOIN classes c ON s.class_id = c.id
        $whereSql
        ORDER BY tp.payment_date DESC, tp.id DESC
    ";
    $stmt = $db->prepare($sqlTrans);
    $stmt->execute($params);
    $resTrans = $stmt->fetchAll();

    foreach ($resTrans as $row) {
        $paymentsList[] = $row;
    }
}

// Sort all payments by payment_date DESC
usort($paymentsList, function($a, $b) {
    return strcmp($b['payment_date'] ?? '', $a['payment_date'] ?? '');
});

// Cache student remaining balances to ensure high speed & accurate stats
$studentFinanceCache = [];

if (!function_exists('getCachedStudentRemaining')) {
    function getCachedStudentRemaining($studentId, &$cache, $db) {
        if (isset($cache[$studentId])) {
            return $cache[$studentId];
        }
        // Get enrollment final amount & paid amount
        $stmt = $db->prepare("
            SELECT e.final_amount, IFNULL(SUM(p.amount), 0) as total_paid
            FROM enrollments e
            LEFT JOIN payments p ON e.id = p.enrollment_id
            WHERE e.student_id = :sid
            GROUP BY e.id
            ORDER BY e.id DESC LIMIT 1
        ");
        $stmt->execute([':sid' => $studentId]);
        $row = $stmt->fetch();

        if ($row) {
            $remaining = max(0, (float)$row['final_amount'] - (float)$row['total_paid']);
        } else {
            $remaining = 0;
        }
        $cache[$studentId] = $remaining;
        return $remaining;
    }
}

// Calculate summary totals (Totals by Level, Totals by Group, Overall Totals)
$totalPaidOverall = 0;
$uniqueStudents = [];
$totalsByLevel = [];
$totalsByGroup = [];

$formattedRows = [];

foreach ($paymentsList as $item) {
    $pDate       = $item['payment_date'] ? formatDate($item['payment_date']) : '-';
    $studentName = trim($item['first_name'] . ' ' . $item['last_name']);
    $matricule   = $item['matricule'] ?? '-';
    $level       = !empty($item['level_name']) ? $item['level_name'] : 'Non spécifié';
    $group       = !empty($item['group_name']) ? $item['group_name'] : 'Non affecté';
    $amountPaid  = (float)$item['amount'];
    
    $remaining   = getCachedStudentRemaining($item['student_id'], $studentFinanceCache, $db);
    
    // Status text
    if ($remaining == 0) {
        $statusText = 'Solde (Payé)';
    } elseif ($remaining > 0 && $amountPaid > 0) {
        $statusText = 'Partiel (En cours)';
    } else {
        $statusText = 'En retard';
    }

    $modeMap = [
        'cash'     => 'Espèces',
        'check'    => 'Chèque',
        'transfer' => 'Virement',
        'card'     => 'Carte bancaire',
        'other'    => 'Autre'
    ];
    $modeText = $modeMap[$item['payment_mode'] ?? 'cash'] ?? ($item['payment_mode'] ?: 'Espèces');

    $formattedRows[] = [
        'date'            => $pDate,
        'student_name'    => $studentName,
        'matricule'       => $matricule,
        'level'           => $level,
        'group'           => $group,
        'amount_paid'     => $amountPaid,
        'amount_remaining'=> $remaining,
        'mode'            => $modeText,
        'status'          => $statusText,
        'category'        => $item['category_label'] ?? 'Formation',
        'receipt_no'      => $item['receipt_no'] ?? '-'
    ];

    // Totals accumulation
    $totalPaidOverall += $amountPaid;
    $uniqueStudents[$item['student_id']] = true;

    // By Level
    if (!isset($totalsByLevel[$level])) {
        $totalsByLevel[$level] = ['count' => 0, 'paid' => 0];
    }
    $totalsByLevel[$level]['count']++;
    $totalsByLevel[$level]['paid'] += $amountPaid;

    // By Group
    if (!isset($totalsByGroup[$group])) {
        $totalsByGroup[$group] = ['level' => $level, 'count' => 0, 'paid' => 0];
    }
    $totalsByGroup[$group]['count']++;
    $totalsByGroup[$group]['paid'] += $amountPaid;
}

// ---------------------------------------------------------
// EXCEL EXPORT DIRECT STREAM (if action === 'export')
// ---------------------------------------------------------
if ($action === 'export') {
    while (ob_get_level()) {
        ob_end_clean();
    }

    $filename = 'Export_Paiements_' . date('Y-m-d_His') . '.xls';
    
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0, no-cache, must-revalidate');
    header('Pragma: public');
    header('Expires: 0');

    // UTF-8 BOM for automatic Excel character encoding recognition
    echo "\xEF\xBB\xBF";
    ?>
    <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <!--[if gte mso 9]>
        <xml>
            <x:ExcelWorkbook>
                <x:ExcelWorksheets>
                    <x:ExcelWorksheet>
                        <x:Name>Paiements</x:Name>
                        <x:WorksheetOptions>
                            <x:DisplayGridlines/>
                        </x:WorksheetOptions>
                    </x:ExcelWorksheet>
                </x:ExcelWorksheets>
            </x:ExcelWorkbook>
        </xml>
        <![endif]-->
        <style>
            body { font-family: Calibri, Arial, sans-serif; }
            .title { font-size: 16pt; font-weight: bold; color: #1e3a8a; text-align: center; }
            .subtitle { font-size: 11pt; color: #4b5563; text-align: center; font-style: italic; }
            .header-cell { background-color: #4f46e5; color: #ffffff; font-weight: bold; text-align: center; border: 1px solid #3730a3; padding: 6px; }
            .sub-header { background-color: #10b981; color: #ffffff; font-weight: bold; border: 1px solid #059669; padding: 5px; }
            .data-cell { border: 1px solid #d1d5db; padding: 5px; vertical-align: middle; }
            .num-cell { border: 1px solid #d1d5db; padding: 5px; text-align: right; mso-number-format: "#,##0.00"; }
            .center-cell { border: 1px solid #d1d5db; padding: 5px; text-align: center; }
            .total-row { background-color: #f3f4f6; font-weight: bold; border-top: 2px solid #111827; }
            .summary-title { background-color: #3b82f6; color: #ffffff; font-weight: bold; text-align: left; padding: 6px; }
        </style>
    </head>
    <body>
        <table>
            <tr>
                <td colspan="9" class="title">Rapport d'Exportation des Paiements</td>
            </tr>
            <tr>
                <td colspan="9" class="subtitle">École Internationale Excel &bull; Généré le <?= date('d/m/Y H:i') ?> &bull; Période : <?= htmlspecialchars($periodLabel) ?></td>
            </tr>
            <tr><td colspan="9"></td></tr>

            <!-- SECTION 1: RESUME DES TOTALISATIONS -->
            <tr>
                <td colspan="9" class="summary-title">1. RÉSUMÉ ET TOTALISATIONS PAR NIVEAU, GROUPE ET PÉRIODE</td>
            </tr>
            <tr class="sub-header">
                <td colspan="3">Critère / Catégorie</td>
                <td colspan="3" style="text-align: center;">Nombre de Versem.</td>
                <td colspan="3" style="text-align: right;">Total Payé (<?= CURRENCY ?>)</td>
            </tr>
            <tr>
                <td colspan="3" class="data-cell"><strong>Total Général Période</strong> (<?= htmlspecialchars($periodLabel) ?>)</td>
                <td colspan="3" class="center-cell"><strong><?= count($formattedRows) ?></strong></td>
                <td colspan="3" class="num-cell"><strong><?= number_format($totalPaidOverall, 2, '.', ' ') ?></strong></td>
            </tr>
            
            <!-- Totals by Level -->
            <tr><td colspan="9" style="background-color: #e0e7ff; font-weight: bold; padding: 4px;">Sous-totaux par Niveau :</td></tr>
            <?php foreach ($totalsByLevel as $lvlName => $lvlData): ?>
            <tr>
                <td colspan="3" class="data-cell">&bull; Niveau : <?= htmlspecialchars($lvlName) ?></td>
                <td colspan="3" class="center-cell"><?= $lvlData['count'] ?></td>
                <td colspan="3" class="num-cell"><?= number_format($lvlData['paid'], 2, '.', ' ') ?></td>
            </tr>
            <?php endforeach; ?>

            <!-- Totals by Group -->
            <tr><td colspan="9" style="background-color: #d1fae5; font-weight: bold; padding: 4px;">Sous-totaux par Groupe / Classe :</td></tr>
            <?php foreach ($totalsByGroup as $grpName => $grpData): ?>
            <tr>
                <td colspan="3" class="data-cell">&bull; Groupe : <?= htmlspecialchars($grpName) ?> (<?= htmlspecialchars($grpData['level']) ?>)</td>
                <td colspan="3" class="center-cell"><?= $grpData['count'] ?></td>
                <td colspan="3" class="num-cell"><?= number_format($grpData['paid'], 2, '.', ' ') ?></td>
            </tr>
            <?php endforeach; ?>

            <tr><td colspan="9"></td></tr>
            <tr><td colspan="9"></td></tr>

            <!-- SECTION 2: TABLEAU DETAIL DES PAIEMENTS -->
            <tr>
                <td colspan="9" class="summary-title">2. DÉTAIL DES PAIEMENTS DES ÉTUDIANTS</td>
            </tr>
            <tr>
                <th class="header-cell">Date</th>
                <th class="header-cell">Étudiant</th>
                <th class="header-cell">Matricule</th>
                <th class="header-cell">Niveau</th>
                <th class="header-cell">Groupe</th>
                <th class="header-cell">Montant payé (<?= CURRENCY ?>)</th>
                <th class="header-cell">Montant restant (<?= CURRENCY ?>)</th>
                <th class="header-cell">Mode de paiement</th>
                <th class="header-cell">Statut</th>
            </tr>
            <?php if (empty($formattedRows)): ?>
                <tr>
                    <td colspan="9" class="center-cell" style="color: #6b7280; font-style: italic; padding: 15px;">Aucun paiement trouvé pour les filtres sélectionnés.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($formattedRows as $row): ?>
                    <tr>
                        <td class="center-cell"><?= htmlspecialchars($row['date']) ?></td>
                        <td class="data-cell"><strong><?= htmlspecialchars($row['student_name']) ?></strong></td>
                        <td class="center-cell"><?= htmlspecialchars($row['matricule']) ?></td>
                        <td class="data-cell"><?= htmlspecialchars($row['level']) ?></td>
                        <td class="data-cell"><?= htmlspecialchars($row['group']) ?></td>
                        <td class="num-cell" style="color: #047857; font-weight: bold;"><?= number_format($row['amount_paid'], 2, '.', ' ') ?></td>
                        <td class="num-cell" style="color: #b91c1c;"><?= number_format($row['amount_remaining'], 2, '.', ' ') ?></td>
                        <td class="center-cell"><?= htmlspecialchars($row['mode']) ?></td>
                        <td class="center-cell"><?= htmlspecialchars($row['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="5" class="data-cell" style="text-align: right; font-weight: bold;">TOTAL GÉNÉRAL :</td>
                    <td class="num-cell" style="color: #047857; font-size: 11pt; font-weight: bold;"><?= number_format($totalPaidOverall, 2, '.', ' ') ?> <?= CURRENCY ?></td>
                    <td colspan="3" class="data-cell"></td>
                </tr>
            <?php endif; ?>
        </table>
    </body>
    </html>
    <?php
    exit;
}

// ---------------------------------------------------------
// WEB INTERFACE PREVIEW MODE (HTML UI)
// ---------------------------------------------------------
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

// Fetch distinct levels for filter dropdown
$levels = $db->query("
    SELECT DISTINCT level FROM classes 
    WHERE level IS NOT NULL AND level != '' 
    ORDER BY level ASC
")->fetchAll(PDO::FETCH_COLUMN);

// Fetch classes for filter dropdown
$classes = $db->query("SELECT id, name, level FROM classes ORDER BY name ASC")->fetchAll();

// Fetch students for filter dropdown
$students = $db->query("SELECT id, first_name, last_name, matricule FROM students ORDER BY last_name, first_name ASC")->fetchAll();
?>

<main id="main-content">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1">
                <i class="bi bi-file-earmark-excel text-success me-2"></i>
                Exporter les Paiements en Excel
            </h3>
            <p class="text-muted mb-0">Filtrez les versements et générez un fichier Excel (.xls) complet avec totalisations.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/payments/index.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Retour aux Paiements
            </a>
        </div>
    </div>

    <!-- FILTER CARD FORM -->
    <div class="card card-saas p-4 mb-4">
        <h5 class="fw-bold mb-3"><i class="bi bi-funnel text-primary me-2"></i>Filtres d'exportation</h5>
        
        <form method="GET" action="/payments/export_excel.php" id="filterForm">
            <div class="row g-3">
                <!-- Niveau -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Niveau</label>
                    <select name="level" class="form-select">
                        <option value="">-- Tous les niveaux --</option>
                        <?php foreach ($levels as $lvl): ?>
                            <option value="<?= sanitize($lvl) ?>" <?= $filterLevel === $lvl ? 'selected' : '' ?>>
                                <?= sanitize($lvl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Groupe / Classe -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Groupe / Classe</label>
                    <select name="class_id" class="form-select">
                        <option value="">-- Tous les groupes --</option>
                        <?php foreach ($classes as $cls): ?>
                            <option value="<?= $cls['id'] ?>" <?= $filterClassId == $cls['id'] ? 'selected' : '' ?>>
                                <?= sanitize($cls['name']) ?> <?= $cls['level'] ? '('.sanitize($cls['level']).')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Étudiant -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Étudiant</label>
                    <select name="student_id" class="form-select">
                        <option value="">-- Tous les étudiants --</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= $filterStudentId == $st['id'] ? 'selected' : '' ?>>
                                <?= sanitize($st['last_name'] . ' ' . $st['first_name'] . ' (' . $st['matricule'] . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Catégorie de paiement -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Catégorie</label>
                    <select name="category" class="form-select">
                        <option value="all" <?= $category === 'all' ? 'selected' : '' ?>>Tous les paiements</option>
                        <option value="formation" <?= $category === 'formation' ? 'selected' : '' ?>>Frais de Formation</option>
                        <option value="inscription" <?= $category === 'inscription' ? 'selected' : '' ?>>Frais d'Inscription</option>
                        <option value="transport" <?= $category === 'transport' ? 'selected' : '' ?>>Transport</option>
                    </select>
                </div>

                <!-- Type de Période -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Type de Période</label>
                    <select name="period_type" id="periodTypeSelect" class="form-select" onchange="togglePeriodFields()">
                        <option value="all" <?= $periodType === 'all' ? 'selected' : '' ?>>Toutes les dates</option>
                        <option value="day" <?= $periodType === 'day' ? 'selected' : '' ?>>Jour (Date précise)</option>
                        <option value="week" <?= $periodType === 'week' ? 'selected' : '' ?>>Semaine</option>
                        <option value="month" <?= $periodType === 'month' ? 'selected' : '' ?>>Mois</option>
                        <option value="custom" <?= $periodType === 'custom' ? 'selected' : '' ?>>Période personnalisée</option>
                    </select>
                </div>

                <!-- Field: Day -->
                <div class="col-12 col-md-4 col-lg-3 period-field" id="fieldDay" style="display:none;">
                    <label class="form-label fw-semibold">Jour spécifique</label>
                    <input type="date" name="filter_day" class="form-control" value="<?= sanitize($filterDay) ?>">
                </div>

                <!-- Field: Week -->
                <div class="col-12 col-md-4 col-lg-3 period-field" id="fieldWeek" style="display:none;">
                    <label class="form-label fw-semibold">Semaine</label>
                    <input type="week" name="filter_week" class="form-control" value="<?= sanitize($filterWeek) ?>">
                </div>

                <!-- Field: Month -->
                <div class="col-12 col-md-4 col-lg-3 period-field" id="fieldMonth" style="display:none;">
                    <label class="form-label fw-semibold">Mois</label>
                    <input type="month" name="filter_month" class="form-control" value="<?= sanitize($filterMonth) ?>">
                </div>

                <!-- Fields: Custom Range -->
                <div class="col-12 col-md-4 col-lg-3 period-field" id="fieldCustomFrom" style="display:none;">
                    <label class="form-label fw-semibold">Date Début</label>
                    <input type="date" name="date_from" class="form-control" value="<?= sanitize($dateFrom) ?>">
                </div>
                <div class="col-12 col-md-4 col-lg-3 period-field" id="fieldCustomTo" style="display:none;">
                    <label class="form-label fw-semibold">Date Fin</label>
                    <input type="date" name="date_to" class="form-control" value="<?= sanitize($dateTo) ?>">
                </div>

                <!-- Recherche globale -->
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label fw-semibold">Recherche libre</label>
                    <input type="text" name="q" class="form-control" placeholder="Nom, matricule, reçu..." value="<?= sanitize($filterSearch) ?>">
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 mt-4 pt-2 border-top">
                <button type="submit" name="action" value="preview" class="btn btn-primary">
                    <i class="bi bi-search me-1"></i> Filtrer & Prévisualiser
                </button>
                <button type="submit" name="action" value="export" class="btn btn-success shadow-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Télécharger Fichier Excel (.xls)
                </button>
            </div>
        </form>
    </div>

    <!-- SUMMARY RESUME CARDS -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 border-start border-success border-4">
                <small class="text-muted d-block">Total Encaissements</small>
                <h4 class="fw-bold text-success mb-0"><?= formatMoney($totalPaidOverall) ?></h4>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 border-start border-primary border-4">
                <small class="text-muted d-block">Nombre de Versements</small>
                <h4 class="fw-bold text-primary mb-0"><?= count($formattedRows) ?></h4>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 border-start border-info border-4">
                <small class="text-muted d-block">Étudiants Concernés</small>
                <h4 class="fw-bold text-info mb-0"><?= count($uniqueStudents) ?></h4>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-md-3">
            <div class="card card-saas p-3 border-start border-warning border-4">
                <small class="text-muted d-block">Période Filtrée</small>
                <span class="fw-bold text-dark d-block text-truncate" title="<?= sanitize($periodLabel) ?>"><?= sanitize($periodLabel) ?></span>
            </div>
        </div>
    </div>

    <!-- ACCORDION SUMMARY BY LEVEL & GROUP -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card card-saas p-4 h-100">
                <h6 class="fw-bold text-primary mb-3"><i class="bi bi-layers me-2"></i>Totaux par Niveau</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Niveau</th>
                                <th class="text-center">Versements</th>
                                <th class="text-end">Total Payé</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($totalsByLevel)): ?>
                                <tr><td colspan="3" class="text-center text-muted">Aucune donnée</td></tr>
                            <?php else: ?>
                                <?php foreach ($totalsByLevel as $lvlName => $lvlData): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= sanitize($lvlName) ?></td>
                                        <td class="text-center"><?= $lvlData['count'] ?></td>
                                        <td class="text-end text-success fw-bold"><?= formatMoney($lvlData['paid']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-12 col-lg-6">
            <div class="card card-saas p-4 h-100">
                <h6 class="fw-bold text-success mb-3"><i class="bi bi-people me-2"></i>Totaux par Groupe / Classe</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Groupe</th>
                                <th>Niveau</th>
                                <th class="text-end">Total Payé</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($totalsByGroup)): ?>
                                <tr><td colspan="3" class="text-center text-muted">Aucune donnée</td></tr>
                            <?php else: ?>
                                <?php foreach ($totalsByGroup as $grpName => $grpData): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= sanitize($grpName) ?></td>
                                        <td><span class="badge bg-secondary"><?= sanitize($grpData['level']) ?></span></td>
                                        <td class="text-end text-success fw-bold"><?= formatMoney($grpData['paid']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- DATA PREVIEW TABLE -->
    <div class="card card-saas p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0"><i class="bi bi-table text-secondary me-2"></i>Prévisualisation des Données</h5>
            <span class="badge bg-light text-dark border"><?= count($formattedRows) ?> résultats</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle border">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Étudiant</th>
                        <th>Matricule</th>
                        <th>Niveau</th>
                        <th>Groupe</th>
                        <th class="text-end">Montant payé</th>
                        <th class="text-end">Montant restant</th>
                        <th class="text-center">Mode</th>
                        <th class="text-center">Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($formattedRows)): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-2 d-block mb-2 text-secondary"></i>
                                Aucun paiement ne correspond aux critères de recherche.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($formattedRows as $row): ?>
                            <tr>
                                <td><?= sanitize($row['date']) ?></td>
                                <td class="fw-semibold text-dark"><?= sanitize($row['student_name']) ?></td>
                                <td><code class="text-primary"><?= sanitize($row['matricule']) ?></code></td>
                                <td><span class="badge bg-light text-dark border"><?= sanitize($row['level']) ?></span></td>
                                <td><?= sanitize($row['group']) ?></td>
                                <td class="text-end text-success fw-bold"><?= formatMoney($row['amount_paid']) ?></td>
                                <td class="text-end text-danger"><?= formatMoney($row['amount_remaining']) ?></td>
                                <td class="text-center"><span class="badge bg-info bg-opacity-10 text-info px-2 py-1"><?= sanitize($row['mode']) ?></span></td>
                                <td class="text-center">
                                    <?php if ($row['status'] === 'Solde (Payé)'): ?>
                                        <span class="badge bg-success">Solde</span>
                                    <?php elseif ($row['status'] === 'Partiel (En cours)'): ?>
                                        <span class="badge bg-warning text-dark">Partiel</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">En retard</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script>
function togglePeriodFields() {
    const val = document.getElementById('periodTypeSelect').value;
    
    // Hide all
    document.querySelectorAll('.period-field').forEach(el => el.style.display = 'none');

    if (val === 'day') {
        document.getElementById('fieldDay').style.display = 'block';
    } else if (val === 'week') {
        document.getElementById('fieldWeek').style.display = 'block';
    } else if (val === 'month') {
        document.getElementById('fieldMonth').style.display = 'block';
    } else if (val === 'custom') {
        document.getElementById('fieldCustomFrom').style.display = 'block';
        document.getElementById('fieldCustomTo').style.display = 'block';
    }
}

document.addEventListener('DOMContentLoaded', function() {
    togglePeriodFields();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
