<?php
// classes/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$classId = (int)($_GET['id'] ?? 0);

if ($classId > 0) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM classes WHERE id = :id");
        $stmt->execute([':id' => $classId]);
        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/classes/index.php');
