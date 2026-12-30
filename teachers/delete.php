<?php
// teachers/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$teacherId = (int)($_GET['id'] ?? 0);

if ($teacherId > 0) {
    try {
        $db = getDB();

        // Récupérer le nom avant suppression pour le log
        $stmtGet = $db->prepare("SELECT first_name, last_name FROM teachers WHERE id = :id");
        $stmtGet->execute([':id' => $teacherId]);
        $teacher = $stmtGet->fetch();

        $stmt = $db->prepare("DELETE FROM teachers WHERE id = :id");
        $stmt->execute([':id' => $teacherId]);

        // ─── Traçabilité ──────────────────────────────────────────────────────
        if ($teacher) {
            logActivity('delete', 'teachers', "Suppression de l'enseignant : {$teacher['first_name']} {$teacher['last_name']}");
        }

        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/teachers/index.php');
