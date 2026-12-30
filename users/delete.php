<?php
// users/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

// Accès réservé au superadmin uniquement
canAccess('superadmin');

$db = getDB();
$userId = (int)($_GET['id'] ?? 0);

if (!$userId) {
    setFlash("Utilisateur introuvable.", 'danger');
    redirect('/users/index.php');
}

$stmtUser = $db->prepare("SELECT * FROM admins WHERE id = :id LIMIT 1");
$stmtUser->execute([':id' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    setFlash("Utilisateur introuvable.", 'danger');
    redirect('/users/index.php');
}

// ─── Sécurités & Gardes-Fous ──────────────────────────────────────────────────
// 1. Impossible de supprimer son propre compte actuellement connecté
if ($userId == $_SESSION['admin_id']) {
    setFlash("Opération impossible : Vous ne pouvez pas supprimer votre propre compte actuellement connecté.", 'danger');
    redirect('/users/index.php');
}

// 2. Impossible de supprimer le compte admin principal prédéfini
if ($user['username'] === 'admin') {
    setFlash("Opération impossible : Le compte administrateur principal du système ne peut pas être supprimé.", 'danger');
    redirect('/users/index.php');
}

// 3. Impossible de supprimer s'il s'agit du dernier superadmin
if ($user['role'] === 'superadmin') {
    $countSuperAdmins = (int)$db->query("SELECT COUNT(*) FROM admins WHERE role = 'superadmin'")->fetchColumn();
    if ($countSuperAdmins <= 1) {
        setFlash("Opération impossible : Impossible de supprimer le seul Super Administrateur restant dans le système.", 'danger');
        redirect('/users/index.php');
    }
}

try {
    $stmtDel = $db->prepare("DELETE FROM admins WHERE id = :id");
    $stmtDel->execute([':id' => $userId]);

    // ─── Traçabilité ──────────────────────────────────────────────
    logActivity('delete', 'users', "Suppression du compte utilisateur : {$user['username']} ({$user['name']}) - Rôle: {$user['role']} (ID: $userId)");

    setFlash("Le compte <strong>" . sanitize($user['name']) . "</strong> (@" . sanitize($user['username']) . ") a été supprimé avec succès.", 'success');
} catch (Exception $e) {
    setFlash("Erreur lors de la suppression du compte : " . $e->getMessage(), 'danger');
}

redirect('/users/index.php');
