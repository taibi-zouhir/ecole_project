<?php
// search.php
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/navbar.php';

$query = trim($_GET['q'] ?? '');
$db = getDB();

$students = [];
$teachers = [];
$classes = [];
$subjects = [];
$payments = [];

if ($query !== '') {
    $qLike = '%' . $query . '%';

    // Students
    $stmtSt = $db->prepare("SELECT * FROM students WHERE first_name LIKE :q OR last_name LIKE :q OR matricule LIKE :q OR cin LIKE :q OR phone LIKE :q ORDER BY id DESC");
    $stmtSt->execute([':q' => $qLike]);
    $students = $stmtSt->fetchAll();

    // Teachers
    $stmtTc = $db->prepare("SELECT * FROM teachers WHERE first_name LIKE :q OR last_name LIKE :q OR cin LIKE :q OR specialty LIKE :q ORDER BY id DESC");
    $stmtTc->execute([':q' => $qLike]);
    $teachers = $stmtTc->fetchAll();

    // Classes
    $stmtCl = $db->prepare("SELECT * FROM classes WHERE name LIKE :q OR code LIKE :q OR formation LIKE :q ORDER BY id DESC");
    $stmtCl->execute([':q' => $qLike]);
    $classes = $stmtCl->fetchAll();

    // Subjects
    $stmtSj = $db->prepare("SELECT * FROM subjects WHERE name LIKE :q OR code LIKE :q ORDER BY id DESC");
    $stmtSj->execute([':q' => $qLike]);
    $subjects = $stmtSj->fetchAll();

    // Payments
    $stmtPy = $db->prepare("
        SELECT p.*, s.first_name, s.last_name 
        FROM payments p 
        JOIN students s ON p.student_id = s.id 
        WHERE p.receipt_no LIKE :q OR s.first_name LIKE :q OR s.last_name LIKE :q 
        ORDER BY p.id DESC
    ");
    $stmtPy->execute([':q' => $qLike]);
    $payments = $stmtPy->fetchAll();
}
?>

<main id="main-content">
    <div class="mb-4">
        <h3 class="fw-bold mb-1"><i class="bi bi-search text-primary me-2"></i>Résultats de recherche</h3>
        <p class="text-muted">Recherche pour : <strong>"<?= sanitize($query) ?>"</strong></p>
    </div>

    <?php if (empty($students) && empty($teachers) && empty($classes) && empty($subjects) && empty($payments)): ?>
        <div class="card card-saas p-5 text-center">
            <i class="bi bi-search text-muted display-1 mb-3"></i>
            <h5 class="fw-bold text-muted">Aucun résultat trouvé</h5>
            <p class="text-muted">Essayez de rechercher par un nom, matricule, code ou numéro de téléphone.</p>
        </div>
    <?php else: ?>
        <!-- Students Results -->
        <?php if (!empty($students)): ?>
            <div class="card card-saas p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-mortarboard text-primary me-2"></i><?= __('students') ?> (<?= count($students) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('matricule') ?></th>
                                <th><?= __('full_name') ?></th>
                                <th><?= __('cin') ?></th>
                                <th><?= __('phone') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $s): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?= sanitize($s['matricule']) ?></span></td>
                                    <td class="fw-semibold"><?= sanitize($s['first_name'] . ' ' . $s['last_name']) ?></td>
                                    <td><?= sanitize($s['cin'] ?? '-') ?></td>
                                    <td><?= sanitize($s['phone'] ?? '-') ?></td>
                                    <td>
                                        <a href="/students/view.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Teachers Results -->
        <?php if (!empty($teachers)): ?>
            <div class="card card-saas p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-person-badge text-purple me-2"></i><?= __('teachers') ?> (<?= count($teachers) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('full_name') ?></th>
                                <th><?= __('specialty') ?></th>
                                <th><?= __('phone') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($teachers as $t): ?>
                                <tr>
                                    <td class="fw-semibold"><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></td>
                                    <td><?= sanitize($t['specialty'] ?? '-') ?></td>
                                    <td><?= sanitize($t['phone'] ?? '-') ?></td>
                                    <td>
                                        <a href="/teachers/view.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <!-- Classes Results -->
        <?php if (!empty($classes)): ?>
            <div class="card card-saas p-4 mb-4">
                <h5 class="fw-bold mb-3"><i class="bi bi-building text-teal me-2"></i><?= __('classes') ?> (<?= count($classes) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('class_code') ?></th>
                                <th><?= __('assigned_class') ?></th>
                                <th><?= __('formation') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($classes as $c): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark border"><?= sanitize($c['code']) ?></span></td>
                                    <td class="fw-semibold"><?= sanitize($c['name']) ?></td>
                                    <td><?= sanitize($c['formation'] ?? '-') ?></td>
                                    <td>
                                        <a href="/classes/view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye me-1"></i> Voir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
