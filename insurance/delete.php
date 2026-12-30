<?php
// insurance/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $db->prepare("DELETE FROM insurance_payments WHERE id = :id");
    $stmt->execute([':id' => $id]);
    setFlash("Enregistrement supprimé avec succès.", 'success');
} else {
    setFlash("Identifiant invalide.", 'danger');
}

redirect('/insurance/index.php');
