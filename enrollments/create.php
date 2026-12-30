<?php
// enrollments/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$selectedStudentId = (int)($_GET['student_id'] ?? 0);

$students = $db->query("SELECT id, matricule, first_name, last_name FROM students ORDER BY first_name ASC")->fetchAll();
$classes = $db->query("SELECT id, name, formation FROM classes ORDER BY name ASC")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $formation = trim($_POST['formation'] ?? '');
    $academicYear = trim($_POST['academic_year'] ?? ACADEMIC_YEAR);
    $enrollmentDate = trim($_POST['enrollment_date'] ?? date('Y-m-d'));
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);
    $status = trim($_POST['status'] ?? 'enrolled');

    if ($studentId <= 0) {
        $errors[] = "Veuillez sélectionner un étudiant.";
    }

    if (empty($errors)) {
        try {
            $finalAmount = max(0, $totalAmount - $discount);

            $stmt = $db->prepare("
                INSERT INTO enrollments (student_id, class_id, formation, academic_year, enrollment_date, total_amount, discount, final_amount, status)
                VALUES (:sid, :cid, :form, :year, :edate, :tot, :disc, :fin, :st)
            ");
            $stmt->execute([
                ':sid' => $studentId,
                ':cid' => $classId,
                ':form' => $formation,
                ':year' => $academicYear,
                ':edate' => $enrollmentDate,
                ':tot' => $totalAmount,
                ':disc' => $discount,
                ':fin' => $finalAmount,
                ':st' => $status
            ]);
            $enrollmentId = $db->lastInsertId();

            // Update student class_id if assigned
            if ($classId !== null) {
                $db->prepare("UPDATE students SET class_id = :cid, formation = :form WHERE id = :sid")->execute([
                    ':cid' => $classId,
                    ':form' => $formation,
                    ':sid' => $studentId
                ]);
            }

            // Generate monthly payment schedule
            getPaymentSchedule($enrollmentId);

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('create', 'enrollments', "Inscription de l'étudiant ID $studentId - Formation: $formation - Montant final: $finalAmount DH");

            setFlash(__('msg_added'), 'success');
            redirect('/payments/student_finance.php?student_id=' . $studentId);

        } catch (Exception $e) {
            $errors[] = "Erreur lors de l'inscription : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-card-checklist text-primary me-2"></i><?= __('add_enrollment') ?></h3>
            <p class="text-muted mb-0">Inscrire un étudiant à une formation et générer l'échéancier</p>
        </div>
        <a href="/enrollments/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card card-saas p-4">
        <form method="POST" action="/enrollments/create.php">
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('students') ?> *</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Sélectionner l'étudiant --</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?= $st['id'] ?>" <?= ($selectedStudentId == $st['id']) ? 'selected' : '' ?>>
                                <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?> (<?= sanitize($st['matricule']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('assigned_class') ?></label>
                    <select name="class_id" class="form-select">
                        <option value=""><?= __('select_class') ?></option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?= $cl['id'] ?>"><?= sanitize($cl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('formation') ?></label>
                    <input type="text" name="formation" class="form-control" placeholder="ex: formattion X">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold"><?= __('academic_year') ?></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize(ACADEMIC_YEAR) ?>">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold">Date d'inscription</label>
                    <input type="date" name="enrollment_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('formation_amount') ?> (<?= CURRENCY ?>) *</label>
                    <input type="number" step="0.01" name="total_amount" class="form-control" placeholder="12000" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('discount') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="discount" class="form-control" placeholder="0">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('status') ?></label>
                    <select name="status" class="form-select">
                        <option value="enrolled"><?= __('enrolled') ?></option>
                        <option value="in_progress"><?= __('in_progress') ?></option>
                        <option value="completed"><?= __('completed') ?></option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/enrollments/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
