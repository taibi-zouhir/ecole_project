<?php
// students/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// Fetch Classes
$stmtClasses = $db->query("SELECT id, name, formation FROM classes ORDER BY name ASC");
$classList = $stmtClasses->fetchAll();

// Fetch Levels
$stmtLevels = $db->query("SELECT id, name FROM levels ORDER BY name ASC");
$levelList = $stmtLevels->fetchAll();

$autoMatricule = generateMatricule();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $matricule = trim($_POST['matricule'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $cin = trim($_POST['cin'] ?? '');
    $dob = trim($_POST['dob'] ?? '');
    $gender = trim($_POST['gender'] ?? 'male');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $regDate = trim($_POST['registration_date'] ?? date('Y-m-d'));
    $classId = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $levelId = !empty($_POST['level_id']) ? (int)$_POST['level_id'] : null;
    $formation = trim($_POST['formation'] ?? '');
    $totalAmount = (float)($_POST['total_amount'] ?? 0);
    $discount = (float)($_POST['discount'] ?? 0);

    if (empty($firstName) || empty($lastName)) {
        $errors[] = "Le nom et prénom de l'étudiant sont obligatoires.";
    }
    
    if (empty($levelId)) {
        $errors[] = "Le champ Niveau est obligatoire.";
    }

    if (empty($errors)) {
        try {
            $db->beginTransaction();

            $stmtIns = $db->prepare("
                INSERT INTO students (matricule, first_name, last_name, cin, dob, gender, phone, email, address, registration_date, class_id, level_id, formation, status)
                VALUES (:m, :fn, :ln, :cin, :dob, :g, :p, :e, :addr, :rd, :cid, :lid, :form, 'active')
            ");
            $stmtIns->execute([
                ':m' => $matricule,
                ':fn' => $firstName,
                ':ln' => $lastName,
                ':cin' => $cin,
                ':dob' => !empty($dob) ? $dob : null,
                ':g' => $gender,
                ':p' => $phone,
                ':e' => $email,
                ':addr' => $address,
                ':rd' => $regDate,
                ':cid' => $classId,
                ':lid' => $levelId,
                ':form' => $formation
            ]);

            $studentId = $db->lastInsertId();

            // Create Enrollment record automatically for student
            $finalAmount = max(0, $totalAmount - $discount);
            $stmtEnr = $db->prepare("
                INSERT INTO enrollments (student_id, class_id, formation, academic_year, enrollment_date, total_amount, discount, final_amount, status)
                VALUES (:sid, :cid, :form, :year, :edate, :tot, :disc, :fin, 'enrolled')
            ");
            $stmtEnr->execute([
                ':sid' => $studentId,
                ':cid' => $classId,
                ':form' => $formation,
                ':year' => ACADEMIC_YEAR,
                ':edate' => $regDate,
                ':tot' => $totalAmount,
                ':disc' => $discount,
                ':fin' => $finalAmount
            ]);
            $enrollmentId = $db->lastInsertId();

            // Initialize 10-month schedule
            getPaymentSchedule($enrollmentId);

            $db->commit();

            // ─── Traçabilité ──────────────────────────────────────────────
            logActivity('create', 'students', "Ajout de l'étudiant : $firstName $lastName (Matricule: $matricule)");

            setFlash(__('msg_added'), 'success');
            redirect('/students/index.php');

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-person-plus text-primary me-2"></i><?= __('add_student') ?></h3>
            <p class="text-muted mb-0">Créer un nouveau profil étudiant et définir son inscription</p>
        </div>
        <a href="/students/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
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
        <form method="POST" action="/students/create.php">
            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Informations Personnelles</h5>
            
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('matricule') ?> *</label>
                    <input type="text" name="matricule" class="form-control bg-light" value="<?= sanitize($autoMatricule) ?>" required readonly>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('first_name') ?> *</label>
                    <input type="text" name="first_name" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('last_name') ?> *</label>
                    <input type="text" name="last_name" class="form-control" required>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('cin') ?></label>
                    <input type="text" name="cin" class="form-control" placeholder="ex: AB123456">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('dob') ?></label>
                    <input type="date" name="dob" class="form-control">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('gender') ?></label>
                    <select name="gender" class="form-select">
                        <option value="male"><?= __('male') ?></option>
                        <option value="female"><?= __('female') ?></option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('phone') ?></label>
                    <input type="text" name="phone" class="form-control" placeholder="+212 6 00 00 00 00">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('email') ?></label>
                    <input type="email" name="email" class="form-control" placeholder="etudiant@ecole.ma">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('registration_date') ?></label>
                    <input type="date" name="registration_date" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('address') ?></label>
                    <input type="text" name="address" class="form-control" placeholder="Adresse complète de l'étudiant">
                </div>
            </div>

            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Classe & Formation</h5>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold">Niveau *</label>
                    <select name="level_id" class="form-select" required>
                        <option value="">Sélectionner un niveau</option>
                        <?php foreach ($levelList as $lvl): ?>
                            <option value="<?= $lvl['id'] ?>"><?= sanitize($lvl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('assigned_class') ?></label>
                    <select name="class_id" class="form-select">
                        <option value=""><?= __('select_class') ?></option>
                        <?php foreach ($classList as $cl): ?>
                            <option value="<?= $cl['id'] ?>"><?= sanitize($cl['name']) ?> (<?= sanitize($cl['formation'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('formation') ?></label>
                    <input type="text" name="formation" class="form-control" >
                </div>
            </div>

            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Informations Financières</h5>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('formation_amount') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="total_amount" class="form-control" placeholder="000">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('discount') ?> (<?= CURRENCY ?>)</label>
                    <input type="number" step="0.01" name="discount" class="form-control" placeholder="0">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="/students/index.php" class="btn btn-light border"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
