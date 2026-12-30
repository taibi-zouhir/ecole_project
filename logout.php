<?php
// logout.php
require_once __DIR__ . '/config/config.php';

// ─── Traçabilité : enregistrer la déconnexion avant de détruire la session ───
if (!empty($_SESSION['admin_id'])) {
    logActivity('logout', 'auth', 'Déconnexion du système');
}

session_unset();
session_destroy();

redirect('/login.php');
