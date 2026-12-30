<?php
// modules/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$moduleId = (int)($_GET['id'] ?? 0);

if ($moduleId > 0) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM modules WHERE id = :id");
        $stmt->execute([':id' => $moduleId]);
        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/modules/index.php');
