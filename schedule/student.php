<?php
// schedule/student.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$sqlStudents = "SELECT s.id, s.matricule, s.first_name, s.last_name, s.class_id, c.name as class_name FROM students s LEFT JOIN classes c ON s.class_id = c.id ORDER BY s.first_name, s.last_name";
$students          = $db->query($sqlStudents)->fetchAll();
$selectedStudentId = (int)($_GET['student_id'] ?? ($students[0]['id'] ?? 0));
$selectedYear      = trim($_GET['academic_year'] ?? ACADEMIC_YEAR);
$selectedSemester  = trim($_GET['semester'] ?? '');
$selectedWeek      = trim($_GET['week'] ?? '');
$selectedPdfLang   = in_array($_GET['pdf_lang'] ?? '', ['fr', 'ar']) ? $_GET['pdf_lang'] : 'fr';

$selectedStudent = null;
$schedules       = [];
$classId         = 0;

if ($selectedStudentId > 0) {
    foreach ($students as $st) {
        if ($st['id'] == $selectedStudentId) { $selectedStudent = $st; $classId = (int)$st['class_id']; break; }
    }
    if ($classId <= 0 && $selectedStudent) {
        $stmtEnr = $db->prepare("SELECT class_id FROM enrollments WHERE student_id = :sid AND class_id IS NOT NULL AND class_id > 0 ORDER BY id DESC LIMIT 1");
        $stmtEnr->execute([':sid' => $selectedStudentId]);
        $classId = (int)$stmtEnr->fetchColumn();
    }
    if ($classId > 0) {
        $sql = "SELECT sc.*, t.first_name, t.last_name, s.name as subject_name, r.name as room_name, r.type as room_type, m.name as module_name, c.name as class_name
                FROM schedules sc JOIN classes c ON sc.class_id = c.id LEFT JOIN teachers t ON sc.teacher_id = t.id
                LEFT JOIN subjects s ON sc.subject_id = s.id LEFT JOIN modules m ON sc.module_id = m.id LEFT JOIN rooms r ON sc.room_id = r.id
                WHERE sc.class_id = :cid";
        $params = [':cid' => $classId];
        if (!empty($selectedYear))     { $sql .= " AND sc.academic_year = :year";     $params[':year']     = $selectedYear; }
        if (!empty($selectedSemester)) { $sql .= " AND sc.semester = :semester";      $params[':semester'] = $selectedSemester; }
        $sql .= " ORDER BY sc.start_time ASC";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll();
        foreach ($results as $row) { $schedules[$row['day_of_week']][] = $row; }
    }
}

$daysOfWeek = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$flash      = getFlash();

$pdfQuery = http_build_query([
    'student_id'   => $selectedStudentId,
    'academic_year'=> $selectedYear,
    'semester'     => $selectedSemester,
    'week'         => $selectedWeek,
    'lang'         => $selectedPdfLang,
]);
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="/schedule/index.php"><i class="bi bi-people me-1"></i> Par Groupe / Classe</a></li>
        <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="/schedule/teacher.php"><i class="bi bi-person-badge me-1"></i> Par Professeur</a></li>
        <li class="nav-item"><a class="nav-link active bg-primary text-white fw-semibold" href="/schedule/student.php"><i class="bi bi-mortarboard me-1"></i> Par Étudiant</a></li>
        <li class="nav-item"><a class="nav-link text-dark fw-semibold" href="/schedule/general.php"><i class="bi bi-globe me-1"></i> Emploi du Temps Général</a></li>
    </ul>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark"><i class="bi bi-mortarboard-fill text-primary me-2"></i>Emploi du Temps Individuel par Étudiant</h3>
            <p class="text-muted mb-0">Recherche automatique du groupe de l'élève et génération de son planning PDF personnalisé.</p>
        </div>
        <a href="/schedule/create.php" class="btn btn-primary shadow-sm"><i class="bi bi-plus-lg me-1"></i> Nouvelle Séance</a>
    </div>

    <!-- Filtre + Actions PDF -->
    <div class="card card-saas p-3 mb-4 shadow-sm border-0">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-person me-1"></i>Sélectionner un Étudiant :</label>
                <select name="student_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($students as $st): ?>
                        <option value="<?= $st['id'] ?>" <?= $st['id'] == $selectedStudentId ? 'selected' : '' ?>>
                            <?= sanitize($st['first_name'] . ' ' . $st['last_name']) ?> (<?= sanitize($st['matricule']) ?>) <?= !empty($st['class_name']) ? '— ' . sanitize($st['class_name']) : '— [Sans groupe]' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-calendar me-1"></i>Année :</label>
                <select name="academic_year" class="form-select" onchange="this.form.submit()">
                    <option value="2025-2026" <?= $selectedYear === '2025-2026' ? 'selected' : '' ?>>2025-2026</option>
                    <option value="2024-2025" <?= $selectedYear === '2024-2025' ? 'selected' : '' ?>>2024-2025</option>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-bookmark me-1"></i>Semestre :</label>
                <select name="semester" class="form-select" onchange="this.form.submit()">
                    <option value="" <?= empty($selectedSemester) ? 'selected' : '' ?>>Tous</option>
                    <option value="S1" <?= $selectedSemester === 'S1' ? 'selected' : '' ?>>Semestre 1</option>
                    <option value="S2" <?= $selectedSemester === 'S2' ? 'selected' : '' ?>>Semestre 2</option>
                </select>
            </div>
            <div class="col-6 col-md-1">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-clock-history me-1"></i>Semaine :</label>
                <input type="text" name="week" class="form-control" placeholder="S1" value="<?= sanitize($selectedWeek) ?>">
            </div>

            <!-- Sélecteur langue PDF -->
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-translate me-1"></i>Langue du PDF :</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_fr_student" value="fr" <?= $selectedPdfLang === 'fr' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary btn-sm" for="lang_fr_student">FR</label>
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_ar_student" value="ar" <?= $selectedPdfLang === 'ar' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success btn-sm" for="lang_ar_student">AR عر</label>
                </div>
            </div>

            <div class="col-12 col-md-2 d-flex gap-1 flex-wrap justify-content-md-end">
                <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-clockwise"></i></button>
                <a href="/schedule/pdf_student.php?<?= $pdfQuery ?>&action=preview" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i>Aperçu</a>
                <a href="/schedule/pdf_student.php?<?= $pdfQuery ?>&action=download" class="btn btn-danger btn-sm text-white shadow-sm"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                <a href="/schedule/pdf_student.php?<?= $pdfQuery ?>&action=print" target="_blank" class="btn btn-outline-dark btn-sm"><i class="bi bi-printer"></i></a>
            </div>
        </form>

        <div class="mt-2 pt-2 border-top d-flex align-items-center gap-2">
            <small class="text-muted">PDF généré en :</small>
            <?php if ($selectedPdfLang === 'ar'): ?>
                <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3"><i class="bi bi-file-earmark-text me-1"></i> العربية — RTL</span>
                <small class="text-muted fst-italic">Le PDF sera généré en arabe avec mise en page RTL.</small>
            <?php else: ?>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary fw-bold px-3"><i class="bi bi-file-earmark-text me-1"></i> Français — LTR</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Info étudiant sélectionné -->
    <?php if ($selectedStudent): ?>
        <div class="card card-saas p-3 mb-4 border-start border-4 <?= ($classId > 0) ? 'border-success bg-white' : 'border-warning bg-light' ?>">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-1 text-dark">
                        <i class="bi bi-person-check text-success me-2"></i>
                        <?= sanitize($selectedStudent['first_name'] . ' ' . $selectedStudent['last_name']) ?>
                        <span class="badge bg-light text-dark border ms-2"><?= sanitize($selectedStudent['matricule']) ?></span>
                    </h5>
                    <p class="text-muted small mb-0">
                        <?php if ($classId > 0): ?>
                            Groupe / Classe rattachée : <strong class="text-primary fs-6"><?= sanitize($selectedStudent['class_name'] ?? 'Classe ID #' . $classId) ?></strong>
                        <?php else: ?>
                            <span class="text-warning fw-bold"><i class="bi bi-exclamation-triangle me-1"></i>Aucun groupe / classe n'est assigné à cet étudiant.</span>
                            <a href="/students/edit.php?id=<?= $selectedStudent['id'] ?>" class="btn btn-sm btn-outline-warning ms-2">Assigner une classe</a>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Grille étudiant -->
    <div class="row g-4">
        <?php foreach ($daysOfWeek as $day): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card card-saas h-100 border-top border-4 <?= empty($schedules[$day]) ? 'border-secondary' : 'border-primary' ?>">
                    <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><?= $day ?></h5>
                        <?php if (!empty($schedules[$day])): ?>
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold"><?= count($schedules[$day]) ?> séance(s)</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($schedules[$day])): ?>
                            <div class="p-4 text-center text-muted"><p class="mb-0 small fst-italic">Aucun cours programmé</p></div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($schedules[$day] as $session):
                                    $sc = 'primary';
                                    if ($session['session_type']==='tp') $sc='info';
                                    if ($session['session_type']==='td') $sc='warning';
                                    if ($session['session_type']==='examen') $sc='danger';
                                ?>
                                    <li class="list-group-item p-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="badge bg-<?= $sc ?> bg-opacity-10 text-<?= $sc ?> fw-bold px-2 py-1"><?= sanitize(substr($session['start_time'],0,5)) ?> - <?= sanitize(substr($session['end_time'],0,5)) ?></span>
                                            <span class="badge bg-light text-dark border"><?= strtoupper(sanitize($session['session_type'])) ?></span>
                                        </div>
                                        <h6 class="fw-bold mb-1 text-dark"><?= sanitize($session['subject_name']) ?></h6>
                                        <div class="text-muted small d-flex flex-column gap-1">
                                            <span><i class="bi bi-person-badge text-primary me-1"></i>Professeur : <strong>Pr. <?= sanitize($session['first_name'] . ' ' . $session['last_name']) ?></strong></span>
                                            <?php if (!empty($session['module_name'])): ?>
                                                <span><i class="bi bi-collection text-secondary me-1"></i>Module : <?= sanitize($session['module_name']) ?></span>
                                            <?php endif; ?>
                                            <span><i class="bi bi-geo-alt text-danger me-1"></i>Salle : <?= sanitize($session['room_name'] ?? 'Non spécifiée') ?></span>
                                        </div>
                                        <div class="mt-2 pt-2 border-top d-flex gap-2 justify-content-end">
                                            <a href="/schedule/edit.php?id=<?= $session['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2" title="Modifier"><i class="bi bi-pencil"></i></a>
                                            <form method="POST" action="/schedule/delete.php" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette séance ?');" class="d-inline m-0 p-0">
                                                <input type="hidden" name="id" value="<?= $session['id'] ?>">
                                                <input type="hidden" name="return_url" value="<?= $_SERVER['REQUEST_URI'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Supprimer"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>