<?php
// schedule/index.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();

$levels            = $db->query("SELECT id, name FROM levels ORDER BY name")->fetchAll();
$selectedLevelId   = (int)($_GET['level_id'] ?? 0);

// Filter classes by level if selected
if ($selectedLevelId > 0) {
    $stmtCls = $db->prepare("SELECT id, name FROM classes WHERE level_id = :lid ORDER BY name");
    $stmtCls->execute([':lid' => $selectedLevelId]);
    $classes = $stmtCls->fetchAll();
} else {
    $classes = $db->query("SELECT id, name FROM classes ORDER BY name")->fetchAll();
}

$selectedClassId   = (int)($_GET['class_id'] ?? ($classes[0]['id'] ?? 0));
$selectedYear      = trim($_GET['academic_year'] ?? ACADEMIC_YEAR);
$selectedSemester  = trim($_GET['semester'] ?? '');
$selectedWeek      = trim($_GET['week'] ?? '');
$selectedPdfLang   = in_array($_GET['pdf_lang'] ?? '', ['fr', 'ar']) ? $_GET['pdf_lang'] : 'fr';

$schedules = [];
if ($selectedClassId > 0) {
    $sql = "
        SELECT sc.*, t.first_name, t.last_name, s.name as subject_name, r.name as room_name, r.type as room_type, m.name as module_name
        FROM schedules sc
        LEFT JOIN teachers t ON sc.teacher_id = t.id
        LEFT JOIN subjects s ON sc.subject_id = s.id
        LEFT JOIN modules m ON sc.module_id = m.id
        LEFT JOIN rooms r ON sc.room_id = r.id
        WHERE sc.class_id = :cid
    ";
    $params = [':cid' => $selectedClassId];
    if (!empty($selectedYear)) {
        $sql .= " AND sc.academic_year = :year";
        $params[':year'] = $selectedYear;
    }
    if (!empty($selectedSemester)) {
        $sql .= " AND sc.semester = :semester";
        $params[':semester'] = $selectedSemester;
    }
    $sql .= " ORDER BY sc.start_time ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
    foreach ($results as $row) {
        $schedules[$row['day_of_week']][] = $row;
    }
}

$daysOfWeek = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
$flash      = getFlash();

// Build PDF URL query params (includes lang)
$pdfQuery = http_build_query([
    'class_id'     => $selectedClassId,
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

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills mb-4 bg-white p-2 rounded shadow-sm border">
        <li class="nav-item">
            <a class="nav-link active bg-primary text-white fw-semibold" href="/schedule/index.php">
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
            <a class="nav-link text-dark fw-semibold" href="/schedule/general.php">
                <i class="bi bi-globe me-1"></i> Emploi du Temps Général
            </a>
        </li>
    </ul>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark"><i class="bi bi-calendar3 text-primary me-2"></i>Emploi du Temps par Groupe</h3>
            <p class="text-muted mb-0">Consultez, filtrez et exportez les emplois du temps officiels en PDF.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="/schedule/create.php" class="btn btn-primary shadow-sm">
                <i class="bi bi-plus-lg me-1"></i> Nouvelle Séance
            </a>
        </div>
    </div>

    <!-- Barre de filtrage & Actions PDF -->
    <div class="card card-saas p-3 mb-4 shadow-sm border-0">
        <form method="GET" class="row g-3 align-items-end">
            <!-- Filtre Niveau -->
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-layers me-1"></i>Niveau :</label>
                <select name="level_id" class="form-select" onchange="this.form.submit()">
                    <option value="0">-- Tous les niveaux --</option>
                    <?php foreach ($levels as $lv): ?>
                        <option value="<?= $lv['id'] ?>" <?= $lv['id'] == $selectedLevelId ? 'selected' : '' ?>>
                            <?= sanitize($lv['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-people me-1"></i>Groupe / Classe :</label>
                <select name="class_id" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $c['id'] == $selectedClassId ? 'selected' : '' ?>>
                            <?= sanitize($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-calendar me-1"></i>Année scolaire :</label>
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

            <!-- Sélecteur de langue du PDF -->
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold text-muted mb-1"><i class="bi bi-translate me-1"></i>Langue du PDF :</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_fr_group" value="fr" <?= $selectedPdfLang === 'fr' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary btn-sm" for="lang_fr_group">
                        <span class="fi fi-fr"></span> FR
                    </label>
                    <input type="radio" class="btn-check" name="pdf_lang" id="lang_ar_group" value="ar" <?= $selectedPdfLang === 'ar' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-success btn-sm" for="lang_ar_group">
                        AR عر
                    </label>
                </div>
            </div>

            <!-- Actions PDF -->
            <div class="col-12 col-md-2 d-flex gap-1 flex-wrap justify-content-md-end">
                <button type="submit" class="btn btn-outline-secondary btn-sm" title="Actualiser">
                    <i class="bi bi-arrow-clockwise"></i>
                </button>
                <a href="/schedule/pdf_group.php?<?= $pdfQuery ?>&action=preview" target="_blank" class="btn btn-outline-primary btn-sm" title="Aperçu PDF">
                    <i class="bi bi-eye me-1"></i>Aperçu
                </a>
                <a href="/schedule/pdf_group.php?<?= $pdfQuery ?>&action=download" class="btn btn-danger btn-sm text-white shadow-sm" title="Télécharger PDF">
                    <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                </a>
                <a href="/schedule/pdf_group.php?<?= $pdfQuery ?>&action=print" target="_blank" class="btn btn-outline-dark btn-sm" title="Imprimer">
                    <i class="bi bi-printer"></i>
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
                <small class="text-muted fst-italic">Le PDF sera généré en français.</small>
            <?php endif; ?>
        </div>
    </div>

    <!-- Grille des séances -->
    <div class="row g-4">
        <?php foreach ($daysOfWeek as $day): ?>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="card card-saas h-100 border-top border-4 <?= empty($schedules[$day]) ? 'border-secondary' : 'border-primary' ?>">
                    <div class="card-header bg-white py-3 border-bottom-0">
                        <h5 class="fw-bold mb-0 text-dark"><?= $day ?></h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($schedules[$day])): ?>
                            <div class="p-4 text-center text-muted">
                                <p class="mb-0">Aucun cours programmé.</p>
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
                                            <span><i class="bi bi-person-badge text-primary me-1"></i><?= sanitize($session['first_name'] . ' ' . $session['last_name']) ?></span>
                                            <span><i class="bi bi-geo-alt text-danger me-1"></i>Salle: <?= sanitize($session['room_name']) ?></span>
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