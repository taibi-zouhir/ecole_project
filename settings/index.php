<?php
// settings/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$stmtSettings = $db->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
$settings = $stmtSettings->fetch(PDO::FETCH_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $schoolName = trim($_POST['school_name'] ?? '');
    $schoolAddress = trim($_POST['school_address'] ?? '');
    $schoolPhone = trim($_POST['school_phone'] ?? '');
    $schoolEmail = trim($_POST['school_email'] ?? '');
    $academicYear = trim($_POST['academic_year'] ?? '2025-2026');
    $currency = trim($_POST['currency'] ?? 'DH');
    $defaultLang = trim($_POST['default_lang'] ?? 'fr');

    if (empty($schoolName)) {
        $errors[] = "Le nom de l'école est obligatoire.";
    }

    if (empty($errors)) {
        try {
            $stmtUpd = $db->prepare("
                UPDATE settings 
                SET school_name = :name, school_address = :addr, school_phone = :phone, 
                    school_email = :email, academic_year = :year, currency = :curr, default_lang = :lang
                WHERE id = 1
            ");
            $stmtUpd->execute([
                ':name' => $schoolName,
                ':addr' => $schoolAddress,
                ':phone' => $schoolPhone,
                ':email' => $schoolEmail,
                ':year' => $academicYear,
                ':curr' => $currency,
                ':lang' => $defaultLang
            ]);

            setFlash(__('msg_updated'), 'success');
            redirect('/settings/index.php');
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

$flash = getFlash();
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4" role="alert">
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-gear text-primary me-2"></i><?= __('settings') ?></h3>
            <p class="text-muted mb-0">Paramètres généraux de l'établissement et préférences du système</p>
        </div>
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

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST" action="/settings/index.php">
            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2"><?= __('school_info') ?></h5>

            <div class="row g-3 mb-4">
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('school_name') ?> *</label>
                    <input type="text" name="school_name" class="form-control" value="<?= sanitize($settings['school_name'] ?? '') ?>" required>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold"><?= __('school_address') ?></label>
                    <input type="text" name="school_address" class="form-control" value="<?= sanitize($settings['school_address'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('school_phone') ?></label>
                    <input type="text" name="school_phone" class="form-control" value="<?= sanitize($settings['school_phone'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('school_email') ?></label>
                    <input type="email" name="school_email" class="form-control" value="<?= sanitize($settings['school_email'] ?? '') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('academic_year') ?></label>
                    <input type="text" name="academic_year" class="form-control" value="<?= sanitize($settings['academic_year'] ?? '2025-2026') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('currency') ?></label>
                    <input type="text" name="currency" class="form-control" value="<?= sanitize($settings['currency'] ?? 'DH') ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold"><?= __('default_language') ?></label>
                    <select name="default_lang" class="form-select">
                        <option value="fr" <?= (($settings['default_lang'] ?? 'fr') === 'fr') ? 'selected' : '' ?>>Français</option>
                        <option value="ar" <?= (($settings['default_lang'] ?? 'fr') === 'ar') ? 'selected' : '' ?>>العربية</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> <?= __('save') ?></button>
            </div>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
