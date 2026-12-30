<?php
// transport/lines/delete.php
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = $db->prepare("DELETE FROM transport_lines WHERE id = ?");
        if ($stmt->execute([$id])) {
            setFlash("Ligne supprimée avec succès.", "success");
        } else {
            setFlash("Erreur lors de la suppression. Cette ligne est peut-être déjà utilisée.", "danger");
        }
    } else {
        setFlash("ID invalide.", "danger");
    }

    redirect('/transport/lines/index.php');
}

// Prevent direct access
redirect('/transport/lines/index.php');
