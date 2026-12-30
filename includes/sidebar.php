<?php
// includes/sidebar.php
$currentPage  = $_SERVER['PHP_SELF'];
$adminRole    = $_SESSION['admin_role'] ?? 'superadmin';
$isSuperAdmin = ($adminRole === 'superadmin');
?>
<aside id="sidebar">
    <a href="/dashboard.php" class="sidebar-brand">
        <i class="bi bi-mortarboard-fill me-2 text-primary"></i>
        <span><?= sanitize(SCHOOL_NAME) ?></span>
    </a>
    
    <ul class="sidebar-menu">
        <li class="<?= (strpos($currentPage, 'dashboard.php') !== false) ? 'active' : '' ?>">
            <a href="/dashboard.php">
                <i class="bi bi-speedometer2"></i>
                <span><?= __('dashboard') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/students/') !== false) ? 'active' : '' ?>">
            <a href="/students/index.php">
                <i class="bi bi-people"></i>
                <span><?= __('students') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/teachers/') !== false) ? 'active' : '' ?>">
            <a href="/teachers/index.php">
                <i class="bi bi-person-badge"></i>
                <span><?= __('teachers') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/subjects/') !== false) ? 'active' : '' ?>">
            <a href="/subjects/index.php">
                <i class="bi bi-journal-bookmark"></i>
                <span><?= __('subjects') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/modules/') !== false) ? 'active' : '' ?>">
            <a href="/modules/index.php">
                <i class="bi bi-collection"></i>
                <span><?= __('modules') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/classes/') !== false) ? 'active' : '' ?>">
            <a href="/classes/index.php">
                <i class="bi bi-building"></i>
                <span><?= __('classes') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/levels/') !== false) ? 'active' : '' ?>">
            <a href="/levels/index.php">
                <i class="bi bi-layers"></i>
                <span>Niveaux</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/rooms/') !== false) ? 'active' : '' ?>">
            <a href="/rooms/index.php">
                <i class="bi bi-door-open"></i>
                <span>Salles</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/enrollments/') !== false) ? 'active' : '' ?>">
            <a href="/enrollments/index.php">
                <i class="bi bi-card-checklist"></i>
                <span><?= __('enrollments') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/attendance/students.php') !== false) ? 'active' : '' ?>">
            <a href="/attendance/students.php">
                <i class="bi bi-calendar-check"></i>
                <span><?= __('student_attendance') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/attendance/teachers.php') !== false) ? 'active' : '' ?>">
            <a href="/attendance/teachers.php">
                <i class="bi bi-calendar-x"></i>
                <span><?= __('teacher_attendance') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/registration/') !== false) ? 'active' : '' ?>">
            <a href="/registration/index.php">
                <i class="bi bi-person-badge"></i>
                <span>Frais Inscription</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/payments/') !== false) ? 'active' : '' ?>">
            <a href="/payments/index.php">
                <i class="bi bi-cash-stack"></i>
                <span>Frais Formation</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/transport/') !== false) ? 'active' : '' ?>">
            <a href="/transport/index.php">
                <i class="bi bi-bus-front"></i>
                <span>Transport</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/insurance/') !== false) ? 'active' : '' ?>">
            <a href="/insurance/index.php">
                <i class="bi bi-shield-check"></i>
                <span>Assurances</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/schedule/') !== false) ? 'active' : '' ?>">
            <a href="/schedule/index.php">
                <i class="bi bi-calendar3"></i>
                <span>Emploi du temps</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/reports/') !== false) ? 'active' : '' ?>">
            <a href="/reports/index.php">
                <i class="bi bi-bar-chart-line"></i>
                <span><?= __('reports') ?></span>
            </a>
        </li>

        <?php if ($isSuperAdmin): ?>
        <!-- ── Menus réservés au Super Administrateur ─── -->
        <li class="<?= (strpos($currentPage, '/users/') !== false) ? 'active' : '' ?>">
            <a href="/users/index.php">
                <i class="bi bi-people-fill"></i>
                <span><?= __('users') ?></span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/logs/') !== false) ? 'active' : '' ?>">
            <a href="/logs/index.php">
                <i class="bi bi-journal-text"></i>
                <span>Journal d'activités</span>
            </a>
        </li>
        <li class="<?= (strpos($currentPage, '/settings/') !== false) ? 'active' : '' ?>">
            <a href="/settings/index.php">
                <i class="bi bi-gear"></i>
                <span><?= __('settings') ?></span>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <!-- Badge de rôle en bas de la sidebar -->
    <div class="mt-auto px-3 py-2 border-top" style="font-size: 0.75rem;">
        <div class="d-flex align-items-center gap-2 text-muted">
            <i class="bi bi-shield-<?= $isSuperAdmin ? 'fill text-danger' : 'text-info' ?>"></i>
            <span class="badge <?= $isSuperAdmin ? 'bg-danger' : 'bg-info' ?> bg-opacity-90">
                <?= $isSuperAdmin ? 'Super Admin' : 'Administratif' ?>
            </span>
        </div>
    </div>
</aside>
