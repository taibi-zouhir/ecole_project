<?php
// classes/view.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$classId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT c.*, t.first_name as teacher_fn, t.last_name as teacher_ln, t.phone as teacher_phone
    FROM classes c
    LEFT JOIN teachers t ON c.teacher_id = t.id
    WHERE c.id = :id
");
$stmt->execute([':id' => $classId]);
$class = $stmt->fetch();

if (!$class) {
    setFlash("Classe introuvable.", "danger");
    redirect('/classes/index.php');
}

// Enrolled Students
$stmtSt = $db->prepare("SELECT * FROM students WHERE class_id = :cid ORDER BY first_name ASC");
$stmtSt->execute([':cid' => $classId]);
$enrolledStudents = $stmtSt->fetchAll();

// Class Subjects
$stmtSubj = $db->prepare("SELECT s.*, t.first_name as tfn, t.last_name as tln FROM subjects s LEFT JOIN teachers t ON s.teacher_id = t.id WHERE s.class_id = :cid");
$stmtSubj->execute([':cid' => $classId]);
$classSubjects = $stmtSubj->fetchAll();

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
            <h3 class="fw-bold mb-1">
                <i class="bi bi-building text-teal me-2"></i>
                <?= sanitize($class['name']) ?>
                <span class="badge bg-light text-dark border fs-6 ms-2"><?= sanitize($class['code']) ?></span>
            </h3>
            <p class="text-muted mb-0">Salle: <strong><?= sanitize($class['room'] ?? 'N/A') ?></strong> • Niveau: <strong><?= sanitize($class['level'] ?? 'N/A') ?></strong> • Année: <strong><?= sanitize($class['academic_year']) ?></strong></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/schedule/pdf_group.php?class_id=<?= $classId ?>&action=preview" target="_blank" class="btn btn-outline-info" title="Aperçu Emploi du Temps">
                <i class="bi bi-eye me-1"></i> Emploi du Temps
            </a>
            <a href="/schedule/pdf_group.php?class_id=<?= $classId ?>&action=download" class="btn btn-outline-danger" title="Télécharger PDF">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>
            <a href="/schedule/pdf_group.php?class_id=<?= $classId ?>&action=print" target="_blank" class="btn btn-outline-dark" title="Imprimer Emploi du Temps">
                <i class="bi bi-printer"></i>
            </a>
            <a href="/classes/edit.php?id=<?= $classId ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> <?= __('edit') ?></a>
            <a href="/classes/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
        </div>
    </div>

    <!-- Enrolled Students Table Card -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-8">
            <div class="card card-saas p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-people me-2"></i>Étudiants Inscrits (<?= count($enrolledStudents) ?> / <?= $class['max_students'] ?>)</h5>
                    <a href="/students/create.php?class_id=<?= $classId ?>" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i> Ajouter</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('matricule') ?></th>
                                <th><?= __('full_name') ?></th>
                                <th><?= __('phone') ?></th>
                                <th><?= __('status') ?></th>
                                <th><?= __('actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($enrolledStudents)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">Aucun étudiant inscrit dans cette classe.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($enrolledStudents as $s): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($s['matricule']) ?></span></td>
                                        <td class="fw-semibold">
                                            <a href="/students/view.php?id=<?= $s['id'] ?>" class="text-decoration-none text-dark">
                                                <?= sanitize($s['first_name'] . ' ' . $s['last_name']) ?>
                                            </a>
                                        </td>
                                        <td><?= sanitize($s['phone'] ?? '-') ?></td>
                                        <td>
                                            <span class="badge bg-success"><?= __($s['status']) ?></span>
                                        </td>
                                        <td>
                                            <a href="/students/view.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Class Info & Subjects -->
        <div class="col-12 col-lg-4">
            <div class="card card-saas p-4 mb-4">
                <h5 class="fw-bold text-teal mb-3 border-bottom pb-2"><i class="bi bi-person-badge me-2"></i>Professeur Principal</h5>
                <?php if ($class['teacher_fn']): ?>
                    <p class="fw-bold fs-5 mb-1"><?= sanitize($class['teacher_fn'] . ' ' . $class['teacher_ln']) ?></p>
                    <p class="text-muted small mb-0"><i class="bi bi-telephone me-1"></i> <?= sanitize($class['teacher_phone'] ?? 'N/A') ?></p>
                <?php else: ?>
                    <p class="text-muted mb-0">Aucun professeur principal assigné.</p>
                <?php endif; ?>
            </div>

            <div class="card card-saas p-4">
                <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="bi bi-journal-bookmark me-2"></i>Matières de la Classe</h5>
                <?php if (empty($classSubjects)): ?>
                    <p class="text-muted small mb-0">Aucune matière spécifique liée à cette classe.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($classSubjects as $cs): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <strong><?= sanitize($cs['name']) ?></strong>
                                    <small class="d-block text-muted"><?= sanitize($cs['tfn'] ? $cs['tfn'] . ' ' . $cs['tln'] : 'Sans prof') ?></small>
                                </div>
                                <span class="badge bg-light text-dark border"><?= $cs['hours'] ?>h</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
