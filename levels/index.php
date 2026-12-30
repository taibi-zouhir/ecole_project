<?php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

$db = getDB();
$alertMsg  = '';
$alertType = '';

// ─── Traitement des actions POST ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim($_POST['action'] ?? '');

    // Ajouter
    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        if (empty($name)) {
            $alertMsg  = "Le nom du niveau est obligatoire.";
            $alertType = 'danger';
        } else {
            try {
                $stmt = $db->prepare("INSERT INTO levels (name) VALUES (:n)");
                $stmt->execute([':n' => $name]);
                $alertMsg  = "Niveau <strong>" . htmlspecialchars($name) . "</strong> ajouté avec succès.";
                $alertType = 'success';
            } catch (Exception $e) {
                $alertMsg  = "Erreur : ce niveau existe peut-être déjà.";
                $alertType = 'danger';
            }
        }
    }

    // Modifier
    if ($action === 'edit') {
        $id   = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if (empty($name) || $id <= 0) {
            $alertMsg  = "Le nom du niveau est obligatoire.";
            $alertType = 'danger';
        } else {
            try {
                $stmt = $db->prepare("UPDATE levels SET name = :n WHERE id = :id");
                $stmt->execute([':n' => $name, ':id' => $id]);
                $alertMsg  = "Niveau modifié avec succès.";
                $alertType = 'success';
            } catch (Exception $e) {
                $alertMsg  = "Erreur : ce nom de niveau existe peut-être déjà.";
                $alertType = 'danger';
            }
        }
    }

    // Supprimer
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            try {
                $stmt = $db->prepare("DELETE FROM levels WHERE id = :id");
                $stmt->execute([':id' => $id]);
                $alertMsg  = "Niveau supprimé avec succès.";
                $alertType = 'success';
            } catch (Exception $e) {
                $alertMsg  = "Impossible de supprimer ce niveau car il est lié à des étudiants.";
                $alertType = 'danger';
            }
        }
    }
}

// ─── Récupération des niveaux ──────────────────────────────────────────────────
$stmt   = $db->query("SELECT * FROM levels ORDER BY name ASC");
$levels = $stmt->fetchAll();
?>

<main id="main-content">

    <?php if ($alertMsg): ?>
        <div class="alert alert-<?= $alertType ?> alert-dismissible fade show mb-4" role="alert">
            <?= $alertMsg ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-layers text-primary me-2"></i>Niveaux</h3>
            <p class="text-muted mb-0">Gestion des niveaux d'études</p>
        </div>
        <button type="button" class="btn btn-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#modalCreate">
            <i class="bi bi-plus-lg me-1"></i> Ajouter un niveau
        </button>
    </div>

    <div class="card card-saas p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="levelsTable">
                <thead class="table-light">
                    <tr>
                        <th>Nom du Niveau</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($levels)): ?>
                        <tr>
                            <td colspan="2" class="text-center text-muted py-4">Aucun niveau défini. Cliquez sur "Ajouter un niveau" pour commencer.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($levels as $l): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= sanitize($l['name']) ?></td>
                                <td class="text-end">
                                    <div class="btn-group">
                                        <!-- Modifier -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary btn-edit"
                                                title="Modifier"
                                                data-id="<?= $l['id'] ?>"
                                                data-name="<?= sanitize($l['name']) ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalEdit">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <!-- Supprimer -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger btn-delete"
                                                title="Supprimer"
                                                data-id="<?= $l['id'] ?>"
                                                data-name="<?= sanitize($l['name']) ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDelete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- ═══════════════════════ MODAL : AJOUTER ═══════════════════════ -->
<div class="modal fade" id="modalCreate" tabindex="-1" aria-labelledby="modalCreateLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="/levels/index.php">
            <input type="hidden" name="action" value="create">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalCreateLabel">
                        <i class="bi bi-plus-circle text-primary me-2"></i>Ajouter un niveau
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Nom du niveau *</label>
                    <input type="text" name="name" class="form-control" required autofocus placeholder="Ex : 1ère Année">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════════ MODAL : MODIFIER ═══════════════════════ -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="/levels/index.php">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="editLevelId">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalEditLabel">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Modifier le niveau
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Nouveau nom *</label>
                    <input type="text" name="name" id="editLevelName" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ═══════════════════════ MODAL : SUPPRIMER ═══════════════════════ -->
<div class="modal fade" id="modalDelete" tabindex="-1" aria-labelledby="modalDeleteLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="/levels/index.php">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="deleteLevelId">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold text-danger" id="modalDeleteLabel">
                        <i class="bi bi-trash me-2"></i>Confirmer la suppression
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer le niveau <strong id="deleteLevelName"></strong> ?</p>
                    <p class="text-muted small mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Les étudiants associés à ce niveau ne seront pas supprimés.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Supprimer</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
    // Pré-remplir la modal "Modifier"
    document.querySelectorAll('.btn-edit').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('editLevelId').value   = this.dataset.id;
            document.getElementById('editLevelName').value = this.dataset.name;
        });
    });

    // Pré-remplir la modal "Supprimer"
    document.querySelectorAll('.btn-delete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('deleteLevelId').value       = this.dataset.id;
            document.getElementById('deleteLevelName').textContent = this.dataset.name;
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
