<?php
// schedule/create.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// Fetch required lists for dropdowns
$teachers = $db->query("SELECT id, first_name, last_name, specialty FROM teachers WHERE status = 'active' ORDER BY first_name")->fetchAll();
$classes  = $db->query("SELECT id, name, level, level_id FROM classes ORDER BY name")->fetchAll();
$subjects = $db->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll();
$rooms    = $db->query("SELECT id, name, capacity, type FROM rooms WHERE status = 'active' ORDER BY name")->fetchAll();
$levels   = $db->query("SELECT id, name FROM levels ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $classId = (int)$_POST['class_id'];
    $teacherId = (int)$_POST['teacher_id'];
    $subjectId = (int)$_POST['subject_id'];
    $roomId = (int)$_POST['room_id'];
    $dayOfWeek = $_POST['day_of_week'];
    $startTime = $_POST['start_time'];
    $endTime = $_POST['end_time'];
    $sessionType = $_POST['session_type'];
    $notes = trim($_POST['notes']);

    // Server-side validation just in case JS failed
    $overlapSql = "(start_time < :end AND end_time > :start) AND day_of_week = :day";
    $params = [':start' => $startTime, ':end' => $endTime, ':day' => $dayOfWeek];
    
    $conflict = false;
    
    // Teacher check
    $stmt = $db->prepare("SELECT id FROM schedules WHERE teacher_id = :tid AND $overlapSql");
    $stmt->execute(array_merge($params, [':tid' => $teacherId]));
    if ($stmt->fetch()) $conflict = true;
    
    // Class check
    $stmt = $db->prepare("SELECT id FROM schedules WHERE class_id = :cid AND $overlapSql");
    $stmt->execute(array_merge($params, [':cid' => $classId]));
    if ($stmt->fetch()) $conflict = true;
    
    // Room check
    $stmt = $db->prepare("SELECT id FROM schedules WHERE room_id = :rid AND $overlapSql");
    $stmt->execute(array_merge($params, [':rid' => $roomId]));
    if ($stmt->fetch()) $conflict = true;

    if ($conflict) {
        setFlash("Conflit détecté ! Impossible d'ajouter cette séance.", "danger");
    } else {
        $stmtIns = $db->prepare("
            INSERT INTO schedules (day_of_week, start_time, end_time, teacher_id, class_id, subject_id, room_id, session_type, notes)
            VALUES (:day, :start, :end, :tid, :cid, :sid, :rid, :type, :notes)
        ");
        
        if ($stmtIns->execute([
            ':day' => $dayOfWeek,
            ':start' => $startTime,
            ':end' => $endTime,
            ':tid' => $teacherId,
            ':cid' => $classId,
            ':sid' => $subjectId,
            ':rid' => $roomId,
            ':type' => $sessionType,
            ':notes' => $notes
        ])) {
            setFlash("Séance ajoutée à l'emploi du temps avec succès.", "success");
            redirect('/schedule/index.php?class_id=' . $classId);
        } else {
            setFlash("Erreur lors de l'ajout.", "danger");
        }
    }
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Nouvelle Séance</h3>
            <p class="text-muted mb-0">Programmer un cours dans l'emploi du temps.</p>
        </div>
        <a href="/schedule/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Retour</a>
    </div>

    <div class="card card-saas p-4" style="max-width: 800px;">
        <div id="conflict-alert" class="alert alert-danger d-none mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Conflits détectés :</strong>
            <ul id="conflict-list" class="mb-0 mt-2"></ul>
        </div>

        <form method="POST" id="schedule-form">
            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-bold">Niveau <span class="text-muted fw-normal">(filtre optionnel)</span></label>
                    <select id="level_filter" class="form-select">
                        <option value="">-- Tous les niveaux --</option>
                        <?php foreach ($levels as $lv): ?>
                            <option value="<?= $lv['id'] ?>"><?= sanitize($lv['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Classe <span class="text-danger">*</span></label>
                    <select name="class_id" id="class_id" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= $c['id'] ?>" data-level="<?= $c['level_id'] ?>"><?= sanitize($c['name']) ?> (<?= sanitize($c['level']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Professeur <span class="text-danger">*</span></label>
                    <select name="teacher_id" id="teacher_id" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?= $t['id'] ?>"><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?> [<?= sanitize($t['specialty']) ?>]</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Matière <span class="text-danger">*</span></label>
                    <select name="subject_id" id="subject_id" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Salle <span class="text-danger">*</span></label>
                    <select name="room_id" id="room_id" class="form-select" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= $r['id'] ?>"><?= sanitize($r['name']) ?> (Cap: <?= sanitize($r['capacity']) ?>) - <?= sanitize($r['type']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Jour <span class="text-danger">*</span></label>
                    <select name="day_of_week" id="day_of_week" class="form-select" required>
                        <option value="Lundi">Lundi</option>
                        <option value="Mardi">Mardi</option>
                        <option value="Mercredi">Mercredi</option>
                        <option value="Jeudi">Jeudi</option>
                        <option value="Vendredi">Vendredi</option>
                        <option value="Samedi">Samedi</option>
                        <option value="Dimanche">Dimanche</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Heure de début <span class="text-danger">*</span></label>
                    <input type="time" name="start_time" id="start_time" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">Heure de fin <span class="text-danger">*</span></label>
                    <input type="time" name="end_time" id="end_time" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">Type de Séance</label>
                    <select name="session_type" class="form-select">
                        <option value="cours">Cours magistral</option>
                        <option value="td">Travaux Dirigés (TD)</option>
                        <option value="tp">Travaux Pratiques (TP)</option>
                        <option value="examen">Examen / Contrôle</option>
                    </select>
                </div>
                
                <div class="col-md-12">
                    <label class="form-label fw-bold">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>

                <div class="col-12 mt-4 text-end">
                    <button type="button" id="btn-check" class="btn btn-info text-white me-2"><i class="bi bi-shield-check me-1"></i> Vérifier Dispo</button>
                    <button type="submit" id="btn-submit" class="btn btn-primary"><i class="bi bi-calendar-plus me-1"></i> Ajouter la Séance</button>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ─── Filtrage dynamique des classes par niveau ───────────────────────────
    const levelFilter  = document.getElementById('level_filter');
    const classSelect  = document.getElementById('class_id');
    const allOptions   = Array.from(classSelect.options).slice(1); // skip placeholder

    levelFilter.addEventListener('change', function() {
        const selectedLevel = this.value;
        // Remove all options except placeholder
        while (classSelect.options.length > 1) classSelect.remove(1);
        allOptions.forEach(function(opt) {
            if (!selectedLevel || opt.dataset.level == selectedLevel) {
                classSelect.appendChild(opt.cloneNode(true));
            }
        });
        classSelect.value = '';
        document.getElementById('conflict-alert').classList.add('d-none');
    });

    const btnCheck = document.getElementById('btn-check');
    const btnSubmit = document.getElementById('btn-submit');
    const form = document.getElementById('schedule-form');
    
    const fields = ['class_id', 'teacher_id', 'room_id', 'day_of_week', 'start_time', 'end_time'];
    
    // Require re-check if any key field changes
    fields.forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            document.getElementById('conflict-alert').classList.add('d-none');
        });
    });

    btnCheck.addEventListener('click', function() {
        // Validation basique
        const start = document.getElementById('start_time').value;
        const end = document.getElementById('end_time').value;
        if (!start || !end) {
            alert('Veuillez renseigner les heures de début et de fin.');
            return;
        }
        if (start >= end) {
            alert('L\'heure de fin doit être supérieure à l\'heure de début.');
            return;
        }

        const params = new URLSearchParams();
        params.append('day', document.getElementById('day_of_week').value);
        params.append('start', start);
        params.append('end', end);
        params.append('class_id', document.getElementById('class_id').value);
        params.append('teacher_id', document.getElementById('teacher_id').value);
        params.append('room_id', document.getElementById('room_id').value);

        btnCheck.disabled = true;
        btnCheck.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Vérification...';

        fetch('/schedule/api/check_conflict.php?' + params.toString())
            .then(r => r.json())
            .then(data => {
                btnCheck.disabled = false;
                btnCheck.innerHTML = '<i class="bi bi-shield-check me-1"></i> Vérifier Dispo';
                
                const alertBox = document.getElementById('conflict-alert');
                const ul = document.getElementById('conflict-list');
                ul.innerHTML = '';
                
                if (data.has_conflict) {
                    data.messages.forEach(msg => {
                        const li = document.createElement('li');
                        li.textContent = msg;
                        ul.appendChild(li);
                    });
                    alertBox.classList.remove('d-none');
                } else {
                    alertBox.classList.add('d-none');
                    alert('Aucun conflit détecté. Vous pouvez ajouter la séance.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Erreur lors de la vérification.');
                btnCheck.disabled = false;
                btnCheck.innerHTML = '<i class="bi bi-shield-check me-1"></i> Vérifier Dispo';
            });
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
