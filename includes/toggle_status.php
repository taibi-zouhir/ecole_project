<?php
// toggle_status.php — Activer / Désactiver un étudiant ou un professeur
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db      = getDB();
$type    = trim($_GET['type'] ?? '');   // 'student' ou 'teacher'
$id      = (int)($_GET['id'] ?? 0);
$referer = $_SERVER['HTTP_REFERER'] ?? null;

if ($id <= 0 || !in_array($type, ['student', 'teacher'])) {
    setFlash("Paramètres invalides.", "danger");
    redirect($referer ?? '/');
}

try {
    if ($type === 'student') {
        $stmt = $db->prepare("SELECT status, first_name, last_name FROM students WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            setFlash("Étudiant introuvable.", "danger");
            redirect($referer ?? '/students/index.php');
        }

        $newStatus = ($row['status'] === 'active') ? 'inactive' : 'active';
        $db->prepare("UPDATE students SET status = :s WHERE id = :id")->execute([':s' => $newStatus, ':id' => $id]);

        $label = $newStatus === 'active' ? 'activé' : 'désactivé';
        logActivity('update', 'students', "Étudiant {$row['first_name']} {$row['last_name']} $label.");
        setFlash("L'étudiant <strong>{$row['first_name']} {$row['last_name']}</strong> a été <strong>$label</strong>.", 'success');
        redirect($referer ?? '/students/index.php');

    } elseif ($type === 'teacher') {
        $stmt = $db->prepare("SELECT status, first_name, last_name FROM teachers WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            setFlash("Professeur introuvable.", "danger");
            redirect($referer ?? '/teachers/index.php');
        }

        $newStatus = ($row['status'] === 'active') ? 'inactive' : 'active';
        $db->prepare("UPDATE teachers SET status = :s WHERE id = :id")->execute([':s' => $newStatus, ':id' => $id]);

        $label = $newStatus === 'active' ? 'activé' : 'désactivé';
        setFlash("Le professeur <strong>{$row['first_name']} {$row['last_name']}</strong> a été <strong>$label</strong>.", 'success');
        redirect($referer ?? '/teachers/index.php');
    }

} catch (Exception $e) {
    setFlash("Erreur lors de la mise à jour du statut.", "danger");
    redirect($referer ?? '/');
}
