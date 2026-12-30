<?php
// students/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$studentId = (int)($_GET['id'] ?? 0);

if ($studentId > 0) {
    try {
        $db = getDB();

        // Récupérer le nom de l'étudiant avant suppression pour le log
        $stmtGet = $db->prepare("SELECT first_name, last_name, matricule FROM students WHERE id = :id");
        $stmtGet->execute([':id' => $studentId]);
        $student = $stmtGet->fetch();

        $stmt = $db->prepare("DELETE FROM students WHERE id = :id");
        $stmt->execute([':id' => $studentId]);

        // ─── Traçabilité ──────────────────────────────────────────────────────
        if ($student) {
            logActivity('delete', 'students', "Suppression de l'étudiant : {$student['first_name']} {$student['last_name']} (Matricule: {$student['matricule']})");
        }

        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/students/index.php');
