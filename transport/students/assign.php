<?php
// transport/students/assign.php
require_once __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../includes/sidebar.php';
require_once __DIR__ . '/../../includes/navbar.php';

$db = getDB();

// Fetch students not already active in transport
$stmtSt = $db->query("
    SELECT s.id, s.first_name, s.last_name, s.matricule, c.name as class_name
    FROM students s
    LEFT JOIN classes c ON s.class_id = c.id
    WHERE s.status = 'active' AND s.id NOT IN (
        SELECT student_id FROM student_transport WHERE status = 'active' AND uses_transport = 1
    )
    ORDER BY s.first_name, s.last_name
");
$students = $stmtSt->fetchAll();

// Fetch transport lines
$stmtLines = $db->query("SELECT * FROM transport_lines WHERE status = 'active' ORDER BY name");
$lines = $stmtLines->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)$_POST['student_id'];
    $lineId = (int)$_POST['transport_line_id'];
    $stopPoint = trim($_POST['stop_point']);
    $monthlyFee = (float)$_POST['monthly_fee'];

    // Auto-generate transport payment schedule for the academic year (Sept - June)
    $months = [
        'Septembre', 'Octobre', 'Novembre', 'Décembre', 
        'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin'
    ];
    $yearPrefix = explode('-', ACADEMIC_YEAR)[0];
    $yearSuffix = explode('-', ACADEMIC_YEAR)[1] ?? ($yearPrefix + 1);

    try {
        $db->beginTransaction();

        $stmtIns = $db->prepare("
            INSERT INTO student_transport (student_id, transport_line_id, stop_point, monthly_fee, uses_transport, status)
            VALUES (:sid, :lid, :stop, :fee, 1, 'active')
        ");
        $stmtIns->execute([
            ':sid' => $studentId,
            ':lid' => $lineId,
            ':stop' => $stopPoint,
            ':fee' => $monthlyFee
        ]);

        $stId = $db->lastInsertId();

        $stmtPayIns = $db->prepare("
            INSERT INTO transport_payments (student_id, student_transport_id, month_name, month_year, expected_amount, status)
            VALUES (:sid, :stid, :mname, :myear, :exp, 'unpaid')
        ");

        foreach ($months as $index => $m) {
            $myear = ($index < 4) ? $yearPrefix : $yearSuffix;
            $stmtPayIns->execute([
                ':sid' => $studentId,
                ':stid' => $stId,
                ':mname' => $m,
                ':myear' => $myear,
                ':exp' => $monthlyFee
            ]);
        }

        $db->commit();
        setFlash("Étudiant affecté au transport avec succès, échéancier généré.", "success");
        redirect('/transport/students/index.php');
    } catch (Exception $e) {
        $db->rollBack();
        setFlash("Erreur lors de l'affectation : " . $e->getMessage(), "danger");
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Affecter un Étudiant au Transport</h3>
            <p class="text-muted mb-0">Inscrire un étudiant à une ligne de transport existante.</p>
        </div>
        <a href="/transport/students/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-12">
                    <label class="form-label fw-bold">Étudiant <span class="text-danger">*</span></label>
                    <select name="student_id" class="form-select" required>
                        <option value="">-- Sélectionner un étudiant --</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= $s['id'] ?>">
                                <?= sanitize($s['first_name'] . ' ' . $s['last_name']) ?> 
                                (<?= sanitize($s['matricule']) ?>) - <?= sanitize($s['class_name'] ?? 'Aucune classe') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Ligne de Transport <span class="text-danger">*</span></label>
                    <select name="transport_line_id" id="line_select" class="form-select" required>
                        <option value="">-- Sélectionner une ligne --</option>
                        <?php foreach ($lines as $l): ?>
                            <option value="<?= $l['id'] ?>" data-fee="<?= $l['monthly_fee'] ?>">
                                <?= sanitize($l['name']) ?> (<?= sanitize($l['departure_point']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label fw-bold">Tarif Mensuel (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" name="monthly_fee" id="monthly_fee" class="form-control" required>
                </div>
                
                <div class="col-md-12">
                    <label class="form-label fw-bold">Point d'arrêt (Descente) <span class="text-danger">*</span></label>
                    <input type="text" name="stop_point" class="form-control" placeholder="Ex: Arrêt Poste" required>
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Enregistrer et générer l'échéancier</button>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const lineSelect = document.getElementById('line_select');
    const feeInput = document.getElementById('monthly_fee');

    lineSelect.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        if (selected.value) {
            feeInput.value = selected.getAttribute('data-fee');
        } else {
            feeInput.value = '';
        }
    });
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
