<?php
// schedule/delete.php
require_once __DIR__ . '/../includes/header.php'; // ensure sessions & auth are handled

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $return_url = $_POST['return_url'] ?? '/schedule/index.php';

    if ($id > 0) {
        $stmt = $db->prepare("DELETE FROM schedules WHERE id = ?");
        if ($stmt->execute([$id])) {
            setFlash("Séance supprimée avec succès.", "success");
        } else {
            setFlash("Erreur lors de la suppression de la séance.", "danger");
        }
    } else {
        setFlash("ID invalide.", "danger");
    }

    redirect($return_url);
}

// Prevent direct access via GET
redirect('/schedule/index.php');
