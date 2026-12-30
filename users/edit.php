<?php
// users/edit.php
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/navbar.php';

// Accès réservé au superadmin uniquement
canAccess('superadmin');

$db = getDB();
$userId = (int)($_GET['id'] ?? 0);

if (!$userId) {
    setFlash("Utilisateur introuvable.", 'danger');
    redirect('/users/index.php');
}

$stmtUser = $db->prepare("SELECT * FROM admins WHERE id = :id LIMIT 1");
$stmtUser->execute([':id' => $userId]);
$user = $stmtUser->fetch();

if (!$user) {
    setFlash("Utilisateur introuvable.", 'danger');
    redirect('/users/index.php');
}

$errors = [];
$name     = $user['name'];
$username = $user['username'];
$email    = $user['email'] ?? '';
$role     = $user['role'] ?? 'administratif';

$isSelf = ($userId == $_SESSION['admin_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name            = trim($_POST['name'] ?? '');
    $username        = trim($_POST['username'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $newRole         = trim($_POST['role'] ?? 'administratif');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validations
    if (empty($name)) {
        $errors[] = "Le nom complet est obligatoire.";
    }

    if (empty($username)) {
        $errors[] = "Le nom d'utilisateur est obligatoire.";
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
        $errors[] = "Le nom d'utilisateur doit contenir entre 3 et 30 caractères (lettres, chiffres, _ . -).";
    } else {
        // Vérifier l'unicité du nom d'utilisateur en excluant le compte actuel
        $stmtChk = $db->prepare("SELECT COUNT(*) FROM admins WHERE LOWER(username) = LOWER(:u) AND id != :id");
        $stmtChk->execute([':u' => $username, ':id' => $userId]);
        if ($stmtChk->fetchColumn() > 0) {
            $errors[] = "Le nom d'utilisateur '$username' est déjà utilisé par un autre compte.";
        }
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'adresse email saisie n'est pas valide.";
    }

    // Protection des rôles : empêcher le retrait du dernier superadmin
    if ($user['role'] === 'superadmin' && $newRole !== 'superadmin') {
        $countSuperAdmins = (int)$db->query("SELECT COUNT(*) FROM admins WHERE role = 'superadmin'")->fetchColumn();
        if ($countSuperAdmins <= 1) {
            $errors[] = "Impossible de modifier le rôle de ce compte : le système doit avoir au moins un Super Administrateur.";
            $newRole = 'superadmin';
        }
    }

    if (!in_array($newRole, ['superadmin', 'administratif'])) {
        $newRole = $user['role'] ?? 'administratif';
    }

    // Changement de mot de passe facultatif
    $updatePassword = false;
    if (!empty($password)) {
        if (mb_strlen($password) < 4) {
            $errors[] = "Le nouveau mot de passe doit contenir au moins 4 caractères.";
        }
        if ($password !== $confirmPassword) {
            $errors[] = "La confirmation du mot de passe ne correspond pas au mot de passe saisi.";
        }
        $updatePassword = true;
    }

    // Mise à jour si aucune erreur
    if (empty($errors)) {
        try {
            if ($updatePassword) {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                $stmtUpd = $db->prepare("
                    UPDATE admins 
                    SET name = :n, username = :u, email = :e, role = :r, password = :p
                    WHERE id = :id
                ");
                $stmtUpd->execute([
                    ':n'  => $name,
                    ':u'  => $username,
                    ':e'  => !empty($email) ? $email : null,
                    ':r'  => $newRole,
                    ':p'  => $hashedPassword,
                    ':id' => $userId
                ]);
            } else {
                $stmtUpd = $db->prepare("
                    UPDATE admins 
                    SET name = :n, username = :u, email = :e, role = :r
                    WHERE id = :id
                ");
                $stmtUpd->execute([
                    ':n'  => $name,
                    ':u'  => $username,
                    ':e'  => !empty($email) ? $email : null,
                    ':r'  => $newRole,
                    ':id' => $userId
                ]);
            }

            // Si l'utilisateur modifie ses propres informations, mettre à jour la session
            if ($isSelf) {
                $_SESSION['admin_username'] = $username;
                $_SESSION['admin_name']     = $name;
                $_SESSION['admin_role']     = $newRole;
            }

            // ─── Traçabilité ──────────────────────────────────────────────
            $roleLabel = getRoleLabel($newRole);
            logActivity('update', 'users', "Modification du compte utilisateur : $username ($name) - Rôle: $roleLabel (ID: $userId)");

            setFlash("Les modifications du compte <strong>" . sanitize($name) . "</strong> ont été enregistrées avec succès.", 'success');
            redirect('/users/index.php');

        } catch (Exception $e) {
            $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }

    $role = $newRole;
}
?>

<main id="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1"><i class="bi bi-pencil-square text-primary me-2"></i><?= __('edit_user') ?></h3>
            <p class="text-muted mb-0">Modifier les informations et les droits d'accès du compte #<?= $userId ?></p>
        </div>
        <a href="/users/index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Retour à la liste
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <h6 class="fw-bold mb-2"><i class="bi bi-exclamation-triangle-fill me-2"></i>Veuillez corriger les erreurs suivantes :</h6>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $err): ?>
                    <li><?= sanitize($err) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card card-saas p-4" style="max-width: 750px;">
        <form method="POST" action="/users/edit.php?id=<?= $userId ?>" novalidate>
            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Informations Générales</h5>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Nom Complet *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($name) ?>" required>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Nom d'utilisateur (Identifiant) *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-at"></i></span>
                        <input type="text" name="username" class="form-control" value="<?= sanitize($username) ?>" required autocomplete="off">
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Adresse Email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" value="<?= sanitize($email) ?>">
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold"><?= __('user_role') ?> *</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                        <select name="role" class="form-select" required>
                            <option value="administratif" <?= ($role === 'administratif') ? 'selected' : '' ?>>
                                Administratif (Gestion courante, sans accès aux paramètres/logs/comptes)
                            </option>
                            <option value="superadmin" <?= ($role === 'superadmin') ? 'selected' : '' ?>>
                                Super Administrateur (Accès complet à l'ensemble du système)
                            </option>
                        </select>
                    </div>
                </div>
            </div>

            <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">Modifier le Mot de Passe <span class="fw-normal text-muted fs-6">(Optionnel)</span></h5>
            <div class="alert alert-info py-2 small mb-3">
                <i class="bi bi-info-circle me-1"></i> Laissez les champs de mot de passe vides si vous souhaitez conserver le mot de passe actuel.
            </div>

            <div class="row g-3 mb-4">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Nouveau mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" name="password" id="inputPassword" class="form-control" placeholder="••••••••" autocomplete="new-password">
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('inputPassword', 'iconPass')">
                            <i class="bi bi-eye" id="iconPass"></i>
                        </button>
                    </div>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold">Confirmer le nouveau mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                        <input type="password" name="confirm_password" id="inputConfirmPassword" class="form-control" placeholder="••••••••" autocomplete="new-password">
                        <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('inputConfirmPassword', 'iconConfirm')">
                            <i class="bi bi-eye" id="iconConfirm"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2">
                <a href="/users/index.php" class="btn btn-light border px-4"><?= __('cancel') ?></a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-1"></i> Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>
</main>

<script>
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (input.type === "password") {
        input.type = "text";
        icon.classList.remove("bi-eye");
        icon.classList.add("bi-eye-slash");
    } else {
        input.type = "password";
        icon.classList.remove("bi-eye-slash");
        icon.classList.add("bi-eye");
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
