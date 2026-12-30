<?php
// teachers/view.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$teacherId = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("SELECT * FROM teachers WHERE id = :id");
$stmt->execute([':id' => $teacherId]);
$teacher = $stmt->fetch();

if (!$teacher) {
    setFlash("Professeur introuvable.", "danger");
    redirect('/teachers/index.php');
}

// Fetch subjects taught by this teacher
$stmtSubj = $db->prepare("SELECT s.*, c.name as class_name FROM subjects s LEFT JOIN classes c ON s.class_id = c.id WHERE s.teacher_id = :tid");
$stmtSubj->execute([':tid' => $teacherId]);
$subjects = $stmtSubj->fetchAll();

// Teacher Attendance Summary
$stmtAtt = $db->prepare("SELECT status, COUNT(*) as count FROM attendance_teachers WHERE teacher_id = :tid GROUP BY status");
$stmtAtt->execute([':tid' => $teacherId]);
$attCountsRaw = $stmtAtt->fetchAll(PDO::FETCH_KEY_PAIR);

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
                <i class="bi bi-person-badge text-purple me-2"></i>
                <?= sanitize($teacher['first_name'] . ' ' . $teacher['last_name']) ?>
            </h3>
            <p class="text-muted mb-0">Spécialité: <strong><?= sanitize($teacher['specialty'] ?? 'Non spécifiée') ?></strong> • Embauché le <?= formatDate($teacher['hire_date']) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/schedule/pdf_teacher.php?teacher_id=<?= $teacherId ?>&action=preview" target="_blank" class="btn btn-outline-info" title="Aperçu Emploi du Temps">
                <i class="bi bi-eye me-1"></i> Emploi du Temps
            </a>
            <a href="/schedule/pdf_teacher.php?teacher_id=<?= $teacherId ?>&action=download" class="btn btn-outline-danger" title="Télécharger PDF">
                <i class="bi bi-file-earmark-pdf me-1"></i> PDF
            </a>
            <a href="/schedule/pdf_teacher.php?teacher_id=<?= $teacherId ?>&action=print" target="_blank" class="btn btn-outline-dark" title="Imprimer Emploi du Temps">
                <i class="bi bi-printer"></i>
            </a>
            <a href="/teachers/edit.php?id=<?= $teacherId ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i> <?= __('edit') ?></a>
            <?php if ($teacher['status'] === 'active'): ?>
                <a href="/includes/toggle_status.php?type=teacher&id=<?= $teacherId ?>" class="btn btn-warning" title="Désactiver le professeur" onclick="return confirm('Voulez-vous désactiver ce professeur ?');">
                    <i class="bi bi-person-slash me-1"></i> Désactiver
                </a>
            <?php else: ?>
                <a href="/includes/toggle_status.php?type=teacher&id=<?= $teacherId ?>" class="btn btn-success" title="Activer le professeur">
                    <i class="bi bi-person-check me-1"></i> Activer
                </a>
            <?php endif; ?>
            <a href="/teachers/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Details Card -->
        <div class="col-12 col-lg-5">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-purple mb-3 border-bottom pb-2" style="color: #6d28d9;"><i class="bi bi-info-circle me-2"></i><?= __('teacher_details') ?></h5>
                <table class="table table-borderless align-middle mb-0">
                    <tr>
                        <td class="text-muted" style="width: 140px;"><?= __('full_name') ?>:</td>
                        <td class="fw-bold"><?= sanitize($teacher['first_name'] . ' ' . $teacher['last_name']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('cin') ?>:</td>
                        <td><?= sanitize($teacher['cin'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('specialty') ?>:</td>
                        <td><span class="badge bg-purple bg-opacity-10 text-purple fw-bold" style="color: #6d28d9;"><?= sanitize($teacher['specialty'] ?? '-') ?></span></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('phone') ?>:</td>
                        <td><?= sanitize($teacher['phone'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('email') ?>:</td>
                        <td><?= sanitize($teacher['email'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('salary') ?>:</td>
                        <td class="fw-bold text-success"><?= formatMoney($teacher['salary']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted"><?= __('status') ?>:</td>
                        <td>
                            <span class="badge <?= ($teacher['status'] === 'active') ? 'bg-success' : 'bg-secondary' ?>">
                                <?= __($teacher['status']) ?>
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Taught Subjects & Classes Card -->
        <div class="col-12 col-lg-7">
            <div class="card card-saas p-4 h-100">
                <h5 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="bi bi-journal-bookmark me-2"></i><?= __('taught_subjects') ?></h5>
                <div class="table-responsive">
                    <table class="table table-saas align-middle">
                        <thead>
                            <tr>
                                <th><?= __('subject_code') ?></th>
                                <th>Matière</th>
                                <th>Classe concernée</th>
                                <th><?= __('hours_count') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($subjects)): ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">Aucune matière affectée.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($subjects as $s): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark border"><?= sanitize($s['code']) ?></span></td>
                                        <td class="fw-semibold"><?= sanitize($s['name']) ?></td>
                                        <td><?= sanitize($s['class_name'] ?? '-') ?></td>
                                        <td><?= $s['hours'] ?> hrs</td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
