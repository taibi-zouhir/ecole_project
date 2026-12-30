<?php
// includes/navbar.php
$adminName = $_SESSION['admin_name'] ?? 'Administrateur';
$adminRole = $_SESSION['admin_role'] ?? 'superadmin';
$isSuperAdmin = ($adminRole === 'superadmin');
?>
<header id="top-navbar">
    <div class="d-flex align-items-center">
        <button class="btn btn-light d-lg-none me-3" id="sidebar-toggle" type="button">
            <i class="bi bi-list fs-4"></i>
        </button>

        <!-- Global Search Bar -->
        <form action="/search.php" method="GET" class="d-none d-md-flex align-items-center">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control bg-light border-0" placeholder="<?= __('search_placeholder') ?>" style="width: 250px;">
            </div>
        </form>
    </div>

    <div class="d-flex align-items-center gap-3">
        <!-- Language Switcher -->
        <div class="dropdown">
            <button class="btn btn-outline-secondary btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <i class="bi bi-globe"></i>
                <span><?= ($currentLang === 'ar') ? '🇲🇦 العربية' : '🇫🇷 Français' ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li>
                    <a class="dropdown-menu-item dropdown-item d-flex align-items-center gap-2 <?= ($currentLang === 'fr') ? 'active' : '' ?>" href="<?= getLanguageSwitchUrl('fr') ?>">
                        <span>🇫🇷</span> <span>Français</span>
                    </a>
                </li>
                <li>
                    <a class="dropdown-menu-item dropdown-item d-flex align-items-center gap-2 <?= ($currentLang === 'ar') ? 'active' : '' ?>" href="<?= getLanguageSwitchUrl('ar') ?>">
                        <span>🇲🇦</span> <span>العربية</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Lien Logs (superadmin uniquement) -->
        <?php if ($isSuperAdmin): ?>
        <a href="/logs/index.php" class="btn btn-sm btn-outline-warning d-flex align-items-center gap-1" title="Journal des activités">
            <i class="bi bi-journal-text"></i>
            <span class="d-none d-md-inline">Logs</span>
        </a>
        <?php endif; ?>

        <!-- Admin Profile -->
        <div class="dropdown">
            <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <div class="<?= $isSuperAdmin ? 'bg-danger' : 'bg-info' ?> text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                    <i class="bi bi-person-fill"></i>
                </div>
                <div class="d-none d-sm-flex flex-column align-items-start">
                    <span class="fw-semibold text-dark lh-1" style="font-size: 0.85rem;"><?= sanitize($adminName) ?></span>
                    <span class="lh-1 mt-1" style="font-size: 0.7rem;">
                        <span class="badge <?= $isSuperAdmin ? 'bg-danger' : 'bg-info' ?>" style="font-size: 0.6rem;">
                            <?= $isSuperAdmin ? 'Super Admin' : 'Administratif' ?>
                        </span>
                    </span>
                </div>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li class="px-3 py-2 border-bottom">
                    <small class="text-muted d-block">Connecté en tant que</small>
                    <strong class="text-dark"><?= sanitize($adminName) ?></strong>
                    <span class="badge <?= $isSuperAdmin ? 'bg-danger' : 'bg-info' ?> ms-1" style="font-size: 0.65rem;">
                        <?= $isSuperAdmin ? 'Super Admin' : 'Administratif' ?>
                    </span>
                </li>
                <?php if ($isSuperAdmin): ?>
                <li><a class="dropdown-item" href="/settings/index.php"><i class="bi bi-gear me-2"></i><?= __('settings') ?></a></li>
                <li><a class="dropdown-item" href="/logs/index.php"><i class="bi bi-journal-text me-2"></i>Journal d'activités</a></li>
                <li><hr class="dropdown-divider"></li>
                <?php else: ?>
                <li><hr class="dropdown-divider"></li>
                <?php endif; ?>
                <li><a class="dropdown-item text-danger" href="/logout.php"><i class="bi bi-box-arrow-right me-2"></i><?= __('logout') ?></a></li>
            </ul>
        </div>
    </div>
</header>
