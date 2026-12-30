<?php
// payments/delete.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$paymentId = (int)($_GET['id'] ?? 0);

if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'superadmin') {
    setFlash("Accès refusé : vous n'avez pas l'autorisation de supprimer un paiement.", "danger");
    redirect('/payments/index.php');
}

if ($paymentId > 0) {
    try {
        $db = getDB();

        // Récupérer les détails du paiement avant suppression pour le log
        $stmtP = $db->prepare("SELECT p.enrollment_id, p.receipt_no, p.amount, p.student_id, s.first_name, s.last_name FROM payments p JOIN students s ON p.student_id = s.id WHERE p.id = :id");
        $stmtP->execute([':id' => $paymentId]);
        $payment = $stmtP->fetch();

        $enrollmentId = $payment['enrollment_id'] ?? null;

        $stmt = $db->prepare("DELETE FROM payments WHERE id = :id");
        $stmt->execute([':id' => $paymentId]);

        if ($enrollmentId) {
            syncPaymentSchedule($enrollmentId);
        }

        // ─── Traçabilité ──────────────────────────────────────────────────────
        if ($payment) {
            logActivity('delete', 'payments', "Suppression du paiement #{$payment['receipt_no']} de {$payment['amount']} DH pour {$payment['first_name']} {$payment['last_name']}");
        }

        setFlash(__('msg_deleted'), 'success');
    } catch (Exception $e) {
        setFlash("Erreur lors de la suppression : " . $e->getMessage(), 'danger');
    }
}

redirect('/payments/index.php');
