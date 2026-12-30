<?php
// enrollments/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$enrollmentId = (int)($_GET['id'] ?? 0);

if ($enrollmentId > 0) {
    try {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM enrollments WHERE id = :id");
        $stmt->execute([':id' => $enrollmentId]);
        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/enrollments/index.php');
