<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    try {
        $stmt = $db->prepare("DELETE FROM levels WHERE id = :id");
        $stmt->execute([':id' => $id]);
        setFlash("Le niveau a été supprimé.", 'success');
    } catch (Exception $e) {
        setFlash("Impossible de supprimer ce niveau car il est peut-être lié à d'autres données.", 'danger');
    }
}

redirect('/levels/index.php');
