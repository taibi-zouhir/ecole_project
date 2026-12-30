<?php
// schedule/general.php
// General School-wide Schedule View & Management with PDF generation

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

// Fetch filter options
$classes = $db->query("SELECT id, name FROM classes ORDER BY name")->fetchAll();
$teachers = $db->query("SELECT id, first_name, last_name FROM teachers ORDER BY first_name, last_name")->fetchAll();
$rooms = $db->query("SELECT id, name FROM rooms ORDER BY name")->fetchAll();
$subjects = $db->query("SELECT id, name FROM subjects ORDER BY name")->fetchAll();

// Input Filters
$selectedYear      = trim($_GET['academic_year'] ?? ACADEMIC_YEAR);
$selectedSemester  = trim($_GET['semester'] ?? '');
$selectedWeek      = trim($_GET['week'] ?? '');
$selectedClassId   = (int)($_GET['class_id'] ?? 0);
$selectedTeacherId = (int)($_GET['teacher_id'] ?? 0);
$selectedRoomId    = (int)($_GET['room_id'] ?? 0);
$selectedSubjectId = (int)($_GET['subject_id'] ?? 0);
$selectedPdfLang   = in_array($_GET['pdf_lang'] ?? '', ['fr', 'ar']) ? $_GET['pdf_lang'] : 'fr';

// Build SQL Query
$sql = "
    SELECT sc.*,
           c.name as class_name,
           t.first_name, t.last_name,
           s.name as subject_name,
           m.name as module_name,
           r.name as room_name
    FROM schedules sc
    JOIN classes c ON sc.class_id = c.id
    LEFT JOIN teachers t ON sc.teacher_id = t.id
    LEFT JOIN subjects s ON sc.subject_id = s.id
    LEFT JOIN modules m ON sc.module_id = m.id
    LEFT JOIN rooms r ON sc.room_id = r.id
    WHERE 1=1
";

$params = [];

if (!empty($selectedYear)) {
    $sql .= " AND sc.academic_year = :year";
    $params[':year'] = $selectedYear;
}
if (!empty($selectedSemester)) {
    $sql .= " AND sc.semester = :semester";
    $params[':semester'] = $selectedSemester;
}
if ($selectedClassId > 0) {
    $sql .= " AND sc.class_id = :class_id";
    $params[':class_id'] = $selectedClassId;
}
if ($selectedTeacherId > 0) {
    $sql .= " AND sc.teacher_id = :teacher_id";
    $params[':teacher_id'] = $selectedTeacherId;
}
if ($selectedRoomId > 0) {
    $sql .= " AND sc.room_id = :room_id";
    $params[':room_id'] = $selectedRoomId;
}
if ($selectedSubjectId > 0) {
    $sql .= " AND sc.subject_id = :subject_id";
    $params[':subject_id'] = $selectedSubjectId;
}

$sql .= " ORDER BY sc.start_time ASC, c.name ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();

$schedules = [];
foreach ($results as $row) {
    $schedules[$row['day_of_week']][] = $row;
}

$daysOfWeek = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$flash = getFlash();

// PDF Query Parameters
$pdfQuery = http_build_query([
    'academic_year' => $selectedYear,
    'semester'      => $selectedSemester,
    'week'          => $selectedWeek,
    'class_id'      => $selectedClassId,
    'teacher_id'    => $selectedTeacherId,
    'room_id'       => $selectedRoomId,
    'subject_id'    => $selectedSubjectId,
    'lang'          => $selectedPdfLang,
]);
?>

<main id="main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show auto-dismiss mb-4 shadow-sm" role="alert">
            <i class="bi bi-info-circle-fill me-2"></i> <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Navigation Tabs for Schedules -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/schedule/index.php">
                <i class="bi bi-people me-1"></i> Par Groupe / Classe
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/schedule/teacher.php">
                <i class="bi bi-person-badge me-1"></i> Par Professeur
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-dark fw-semibold" href="/schedule/student.php">
                <i class="bi bi-mortarboard me-1"></i> Par Étudiant
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/schedule/general.php">
                <i class="bi bi-globe me-1"></i> Emploi du Temps Général
            </a>
        </li>
    </ul>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark">
                <i class="bi bi-calendar2-range text-primary me-2"></i>Emploi du Temps Général de l'École
            </h3>
            <p class="text-muted mb-0">Vue transversale de l'ensemble des cours, professeurs, groupes et salles de l'établissement.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/schedule/create.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Nouvelle Séance
            </a>
        </div>
    </div>

    <!-- Filtres Avancés & Actions PDF -->
    <div class="card card-saas p-3 mb-4 shadow-sm border-0">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-calendar me-1"></i>Année :</label>
                <select name="academic_year" class="form-select form-select-sm">
                    <option value="2025-2026" <?= $selectedYear === '2025-2026' ? 'selected' : '' ?>>2025-2026</option>
                    <option value="2024-2025" <?= $selectedYear === '2024-2025' ? 'selected' : '' ?>>2024-2025</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-bookmark me-1"></i>Semestre :</label>
                <select name="semester" class="form-select form-select-sm">
                    <option value="" <?= empty($selectedSemester) ? 'selected' : '' ?>>Tous</option>
                    <option value="S1" <?= $selectedSemester === 'S1' ? 'selected' : '' ?>>Semestre 1</option>
                    <option value="S2" <?= $selectedSemester === 'S2' ? 'selected' : '' ?>>Semestre 2</option>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-clock-history me-1"></i>Semaine :</label>
                <input type="text" name="week" class="form-control form-control-sm" placeholder="Semaine..." value="<?= sanitize($selectedWeek) ?>">
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-people me-1"></i>Groupe :</label>
                <select name="class_id" class="form-select form-select-sm">
                    <option value="">Tous les groupes</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $c['id'] == $selectedClassId ? 'selected' : '' ?>><?= sanitize($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-person-badge me-1"></i>Professeur :</label>
                <select name="teacher_id" class="form-select form-select-sm">
                    <option value="">Tous les profs</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $t['id'] == $selectedTeacherId ? 'selected' : '' ?>><?= sanitize($t['first_name'] . ' ' . $t['last_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-geo-alt me-1"></i>Salle :</label>
                <select name="room_id" class="form-select form-select-sm">
                    <option value="">Toutes les salles</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $r['id'] == $selectedRoomId ? 'selected' : '' ?>><?= sanitize($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-book me-1"></i>Matière :</label>
                <select name="subject_id" class="form-select form-select-sm">
                    <option value="">Toutes les matières</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?= $sub['id'] ?>" <?= $sub['id'] == $selectedSubjectId ? 'selected' : '' ?>><?= sanitize($sub['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sélecteur langue PDF -->
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-translate me-1"></i>Langue du PDF :</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_fr_gen" value="fr" <?= $selectedPdfLang === 'fr' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary btn-sm" for="lang_fr_gen">FR</label>
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_ar_gen" value="ar" <?= $selectedPdfLang === 'ar' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success btn-sm" for="lang_ar_gen">AR عر</label>
                </div>
            </div>

            <div class="col-12 col-md-7 d-flex flex-wrap gap-2 justify-content-md-end">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-filter me-1"></i> Filtrer
                </button>
                <a href="/schedule/general.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-arrow-clockwise me-1"></i> Réinitialiser
                </a>
                <a href="/schedule/pdf_general.php?<?= $pdfQuery ?>&action=preview" target="_blank" class="btn btn-sm btn-outline-primary" title="Aperçu du PDF dans un nouvel onglet">
                    <i class="bi bi-eye me-1"></i> Aperçu
                </a>
                <a href="/schedule/pdf_general.php?<?= $pdfQuery ?>&action=download" class="btn btn-sm btn-danger text-white shadow-sm" title="Télécharger le PDF complet">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Générer PDF
                </a>
                <a href="/schedule/pdf_general.php?<?= $pdfQuery ?>&action=print" target="_blank" class="btn btn-sm btn-outline-dark" title="Imprimer directement">
                    <i class="bi bi-printer me-1"></i> Imprimer
                </a>
            </div>
        </form>

        <!-- Badge langue sélectionnée -->
        <div class="mt-2 pt-2 border-top d-flex align-items-center gap-2">
            <small class="text-muted">PDF généré en :</small>
            <?php if ($selectedPdfLang === 'ar'): ?>
                <span class="badge bg-success bg-opacity-10 text-success border border-success fw-bold px-3">
                    <i class="bi bi-file-earmark-text me-1"></i> العربية — RTL
                </span>
                <small class="text-muted fst-italic">Le PDF sera généré en arabe avec mise en page de droite à gauche.</small>
            <?php else: ?>
                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary fw-bold px-3">
                    <i class="bi bi-file-earmark-text me-1"></i> Français — LTR
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Total Séances Count Badge -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="badge bg-light text-dark border px-3 py-2 fs-6">
            <i class="bi bi-info-circle text-primary me-2"></i>Total séances répertoriées : <strong><?= count($results) ?></strong>
        </span>
    </div>

    <!-- Affichage de la grille de l'école -->
    <div class="row g-4">
        <?php foreach ($daysOfWeek as $day): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card card-saas h-100 border-top border-4 <?= empty($schedules[$day]) ? 'border-secondary' : 'border-primary' ?>">
                    <div class="card-header bg-white py-3 border-bottom-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><?= $day ?></h5>
                        <?php if (!empty($schedules[$day])): ?>
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold">
                                <?= count($schedules[$day]) ?> séance(s)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($schedules[$day])): ?>
                            <div class="p-4 text-center text-muted">
                                <p class="mb-0 small fst-italic">Aucune séance programmée</p>
                            </div>
                        <?php else: ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach ($schedules[$day] as $session): 
                                    $sessionColor = 'primary';
                                    if ($session['session_type'] === 'tp') $sessionColor = 'info';
                                    if ($session['session_type'] === 'td') $sessionColor = 'warning';
                                    if ($session['session_type'] === 'examen') $sessionColor = 'danger';
                                ?>
                                    <li class="list-group-item p-3 border-bottom">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <span class="badge bg-<?= $sessionColor ?> bg-opacity-10 text-<?= $sessionColor ?> fw-bold px-2 py-1">
                                                <?= sanitize(substr($session['start_time'], 0, 5)) ?> - <?= sanitize(substr($session['end_time'], 0, 5)) ?>
                                            </span>
                                            <span class="badge bg-light text-dark border"><?= strtoupper(sanitize($session['session_type'])) ?></span>
                                        </div>
                                        <h6 class="fw-bold mb-1 text-dark"><?= sanitize($session['subject_name']) ?></h6>
                                        <div class="text-muted small d-flex flex-column gap-1">
                                            <span><i class="bi bi-people text-primary me-1"></i>Groupe : <strong><?= sanitize($session['class_name']) ?></strong></span>
                                            <span><i class="bi bi-person-badge text-secondary me-1"></i>Prof : <strong>Pr. <?= sanitize($session['first_name'] . ' ' . $session['last_name']) ?></strong></span>
                                            <?php if (!empty($session['module_name'])): ?>
                                                <span><i class="bi bi-collection text-muted me-1"></i>Module : <?= sanitize($session['module_name']) ?></span>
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
