<?php
// login.php
require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    redirect('/dashboard.php');
}

$flash = getFlash();
$isRtl = ($currentLang === 'ar');
?>
<!DOCTYPE html>
<html lang="<?= $currentLang ?>" dir="<?= $isRtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('login_title') ?> - <?= sanitize(SCHOOL_NAME) ?></title>
    <link rel="icon" type="image/x-icon" href="/favicon.ico">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <?php if ($isRtl): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css">
    <?php else: ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <?php endif; ?>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <?php if ($isRtl): ?>
        <link rel="stylesheet" href="/assets/css/rtl.css">
    <?php endif; ?>
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">

<div class="card card-saas shadow-lg border-0" style="max-width: 420px; width: 100%;">
    <div class="card-body p-4 p-sm-5">
        
        <!-- Language Bar -->
        <div class="d-flex justify-content-end mb-3">
            <a href="<?= getLanguageSwitchUrl($currentLang === 'fr' ? 'ar' : 'fr') ?>" class="btn btn-outline-secondary btn-sm text-decoration-none">
                <i class="bi bi-globe me-1"></i> <?= ($currentLang === 'fr') ? '🇲🇦 العربية' : '🇫🇷 Français' ?>
            </a>
        </div>

        <div class="text-center mb-4">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 70px; height: 70px;">
                <i class="bi bi-mortarboard-fill fs-1"></i>
            </div>
            <h4 class="fw-bold text-dark mb-1"><?= sanitize(SCHOOL_NAME) ?></h4>
            <p class="text-muted small"><?= __('login_subtitle') ?></p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form action="/auth/login_process.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label fw-semibold"><?= __('username') ?></label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" name="username" id="username" class="form-control" value="admin" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label fw-semibold"><?= __('password') ?></label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" name="password" id="password" class="form-control" value="admin123" required>
                </div>
            </div>
            <!--
            <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-4">
                <i class="bi bi-info-circle-fill me-2 fs-5"></i>
                <div>
                    <strong>Compte démo :</strong> admin / admin123
                </div>
            </div>
            -->
            <button type="submit" class="btn btn-primary w-100 py-2.5 fw-semibold shadow-sm">
                <i class="bi bi-box-arrow-in-right me-1"></i> <?= __('login_btn') ?>
            </button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
