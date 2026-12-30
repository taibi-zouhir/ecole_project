<?php
// auth/login_process.php
require_once __DIR__ . '/../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/login.php');
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    setFlash(__('msg_login_error'), 'danger');
    redirect('/login.php');
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM admins WHERE username = :username LIMIT 1");
$stmt->execute([':username' => $username]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    // Démarrer la session utilisateur
    $_SESSION['logged_in']      = true;
    $_SESSION['admin_id']       = $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['name'];
    $_SESSION['admin_role']     = $admin['role'] ?? 'superadmin';

    // ─── Traçabilité : enregistrer la connexion ───────────────────────────
    logActivity('login', 'auth', "Connexion réussie depuis l'IP " . ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));

    redirect('/dashboard.php');
} else {
    setFlash(__('msg_login_error'), 'danger');
    redirect('/login.php');
}
