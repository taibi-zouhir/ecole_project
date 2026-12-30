<?php
// payments/generate_unified_receipt.php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../auth/auth_check.php';

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $formationIds = array_filter(explode(',', $_POST['formation_ids'] ?? ''));
    $inscriptionIds = array_filter(explode(',', $_POST['inscription_ids'] ?? ''));
    $transportIds = array_filter(explode(',', $_POST['transport_ids'] ?? ''));
    
    if ($studentId <= 0 || (empty($formationIds) && empty($inscriptionIds) && empty($transportIds))) {
        setFlash("Aucun paiement sélectionné ou étudiant invalide.", "danger");
        redirect('/payments/index.php?tab=unified');
    }

    $items = [];
    $totalAmount = 0;

    try {
        // Collect Formation Payments
        if (!empty($formationIds)) {
            $inClause = implode(',', array_fill(0, count($formationIds), '?'));
            $stmt = $db->prepare("SELECT id, amount, month_covered FROM payments WHERE student_id = ? AND id IN ($inClause)");
            $params = array_merge([$studentId], $formationIds);
            $stmt->execute($params);
            
            foreach ($stmt->fetchAll() as $row) {
                // Determine months from comma-separated string
                $months = array_map('trim', explode(',', $row['month_covered'] ?? ''));
                $monthLabel = '';
                if (!empty($months)) {
                    $monthLabel = implode(', ', array_map('getMonthLabel', $months));
                }
                
                $items[] = [
                    'type' => 'formation',
                    'reference_id' => $row['id'],
                    'month_label' => $monthLabel,
                    'amount_due' => (float)$row['amount'], // Simplify due to paid amount for now to avoid querying schedules again
                    'amount_paid' => (float)$row['amount']
                ];
                $totalAmount += (float)$row['amount'];
            }
        }

        // Collect Inscription Payments
        if (!empty($inscriptionIds)) {
            $inClause = implode(',', array_fill(0, count($inscriptionIds), '?'));
            $stmt = $db->prepare("SELECT id, final_amount, paid_amount FROM registration_fees WHERE student_id = ? AND id IN ($inClause)");
            $params = array_merge([$studentId], $inscriptionIds);
            $stmt->execute($params);
            
            foreach ($stmt->fetchAll() as $row) {
                $items[] = [
                    'type' => 'inscription',
                    'reference_id' => $row['id'],
                    'month_label' => 'Frais d\'inscription',
                    'amount_due' => (float)$row['final_amount'],
                    'amount_paid' => (float)$row['paid_amount']
                ];
                $totalAmount += (float)$row['paid_amount'];
            }
        }

        // Collect Transport Payments
        if (!empty($transportIds)) {
            $inClause = implode(',', array_fill(0, count($transportIds), '?'));
            $stmt = $db->prepare("SELECT id, expected_amount, paid_amount, month_name, month_year FROM transport_payments WHERE student_id = ? AND id IN ($inClause)");
            $params = array_merge([$studentId], $transportIds);
            $stmt->execute($params);
            
            foreach ($stmt->fetchAll() as $row) {
                $items[] = [
                    'type' => 'transport',
                    'reference_id' => $row['id'],
                    'month_label' => $row['month_name'] . ' ' . $row['month_year'],
                    'amount_due' => (float)$row['expected_amount'],
                    'amount_paid' => (float)$row['paid_amount']
                ];
                $totalAmount += (float)$row['paid_amount'];
            }
        }

        if (empty($items)) {
            throw new Exception("Aucun paiement valide trouvé pour cet élève.");
        }

        // Create unified receipt
        $receiptId = createUnifiedReceipt($studentId, $items, 'cash', 'Reçu global');

        // Log
        logActivity('create', 'payments', "Génération d'un reçu unique (ID: $receiptId) de " . formatMoney($totalAmount) . " pour l'élève ID $studentId");

        redirect('/payments/unified_receipt.php?id=' . $receiptId);

    } catch (Exception $e) {
        setFlash("Erreur lors de la génération du reçu : " . $e->getMessage(), "danger");
        redirect('/payments/index.php?tab=unified');
    }
} else {
    redirect('/payments/index.php');
}
