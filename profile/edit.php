<?php
// SocialPets — Editar perfil
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDB();
$userId = $_SESSION['user_id'];
$user = currentUser();

$errors = [];
$success = '';

// ─── Eliminar mascota ───────────────────────────────────
if (isset($_GET['delete_pet'])) {
    $petId = (int)$_GET['delete_pet'];
    if (verifyCsrf($_GET['token'] ?? '')) {
        $stmtDel = $db->prepare('DELETE FROM pets WHERE id = ? AND user_id = ?');
        $stmtDel->execute([$petId, $userId]);
        if ($stmtDel->rowCount()) {
            flashMessage('success', 'Mascota eliminada.');
        }
    }
    redirect(SITE_URL . '/profile/edit.php#pets');
}

// ─── Guardar mascota (add/edit) ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_pet') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token invalido.';
    } else {
        $petId = (int)($_POST['pet_id'] ?? 0);
        $petName = trim($_POST['pet_name'] ?? '');
        $petSpecies = trim($_POST['pet_species'] ?? '');
        $petBreed = trim($_POST['pet_breed'] ?? '');
        $petAgeYears = (int)($_POST['pet_age_years'] ?? 0);
        $petAgeMonths = (int)($_POST['pet_age_months'] ?? 0);
        $petWeight = !empty($_POST['pet_weight']) ? (float)$_POST['pet_weight'] : null;
        $petBio = trim($_POST['pet_bio'] ?? '');

        if (empty($petName)) $errors[] = 'El nombre de la mascota es obligatorio.';
        if (empty($petSpecies)) $errors[] = 'La especie es obligatoria.';

        if (empty($errors)) {
            // Photo upload
            $petPhoto = null;
            if (!empty($_FILES['pet_photo']['name'])) {
                $petPhoto = uploadImage($_FILES['pet_photo'], 'posts');
                if (!$petPhoto) $errors[] = 'Error al subir la foto de la mascota.';
            }

            if (empty($errors)) {
                if ($petId) {
                    // Edit existing
                    $sql = 'UPDATE pets SET name=?, species=?, breed=?, age_years=?, age_months=?, weight_kg=?, bio=?';
                    $params = [$petName, $petSpecies, $petBreed, $petAgeYears, $petAgeMonths, $petWeight, $petBio];
                    if ($petPhoto) {
                        $sql .= ', photo=?';
                        $params[] = $petPhoto;
                    }
                    $sql .= ' WHERE id=? AND user_id=?';
                    $params[] = $petId;
                    $params[] = $userId;
                    $db->prepare($sql)->execute($params);
                } else {
                    // Add new
                    $db->prepare('
                        INSERT INTO pets (user_id, name, species, breed, age_years, age_months, weight_kg, bio, photo)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ')->execute([$userId, $petName, $petSpecies, $petBreed, $petAgeYears, $petAgeMonths, $petWeight, $petBio, $petPhoto ?: 'default_pet.png']);
                }
                flashMessage('success', $petId ? 'Mascota actualizada.' : 'Mascota anadida.');
                redirect(SITE_URL . '/profile/edit.php#pets');
            }
        }
    }
}

// ─── Guardar perfil ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_profile') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token invalido.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $newUsername = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Validaciones
        if (empty($newUsername)) $errors[] = 'El nombre de usuario es obligatorio.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalido.';

        // Username unico
        if ($newUsername !== $user['username']) {
            $stmtCheck = $db->prepare('SELECT 1 FROM users WHERE username = ? AND id != ?');
            $stmtCheck->execute([$newUsername, $userId]);
            if ($stmtCheck->fetchColumn()) $errors[] = 'Ese nombre de usuario ya esta en uso.';
        }

        // Email unico
        if ($email !== $user['email']) {
            $stmtCheck = $db->prepare('SELECT 1 FROM users WHERE email = ? AND id != ?');
            $stmtCheck->execute([$email, $userId]);
            if ($stmtCheck->fetchColumn()) $errors[] = 'Ese email ya esta registrado.';
        }

        // Avatar upload
        $avatarName = null;
        if (!empty($_FILES['avatar']['name'])) {
            $avatarName = uploadImage($_FILES['avatar'], 'avatars');
            if (!$avatarName) $errors[] = 'Error al subir el avatar.';
        }

        // Cover photo upload
        $coverName = null;
        if (!empty($_FILES['cover_photo']['name'])) {
            $coverName = uploadImage($_FILES['cover_photo'], 'avatars');
            if (!$coverName) $errors[] = 'Error al subir la foto de portada.';
        }

        if (empty($errors)) {
            $sql = 'UPDATE users SET full_name=?, username=?, email=?, bio=?, location=?, website=?, phone=?';
            $params = [$fullName, $newUsername, $email, $bio, $location, $website, $phone];

            if ($avatarName) {
                $sql .= ', avatar=?';
                $params[] = $avatarName;
            }
            if ($coverName) {
                $sql .= ', cover_photo=?';
                $params[] = $coverName;
            }

            $sql .= ' WHERE id=?';
            $params[] = $userId;

            $db->prepare($sql)->execute($params);

            flashMessage('success', 'Perfil actualizado correctamente.');
            redirect(SITE_URL . '/profile/edit.php');
        }
    }
}

// ─── Cambiar contrasena ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'change_password') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token invalido.';
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($currentPass, $user['password'])) {
            $errors[] = 'La contrasena actual es incorrecta.';
        }
        if (strlen($newPass) < 6) {
            $errors[] = 'La nueva contrasena debe tener al menos 6 caracteres.';
        }
        if ($newPass !== $confirmPass) {
            $errors[] = 'Las contrasenas no coinciden.';
        }

        if (empty($errors)) {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $userId]);
            flashMessage('success', 'Contrasena cambiada correctamente.');
            redirect(SITE_URL . '/profile/edit.php');
        }
    }
}

// Refresh user data
$stmtUser = $db->prepare('SELECT * FROM users WHERE id = ?');
$stmtUser->execute([$userId]);
$user = $stmtUser->fetch();

// Get pets
$stmtPets = $db->prepare('SELECT * FROM pets WHERE user_id = ? ORDER BY name');
$stmtPets->execute([$userId]);
$myPets = $stmtPets->fetchAll();

// Pet to edit
$editPet = null;
if (isset($_GET['edit_pet'])) {
    $stmtEditPet = $db->prepare('SELECT * FROM pets WHERE id = ? AND user_id = ?');
    $stmtEditPet->execute([(int)$_GET['edit_pet'], $userId]);
    $editPet = $stmtEditPet->fetch();
}

$pageTitle = 'Editar perfil';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container-narrow">

    <?php if (!empty($errors)): ?>
    <div style="margin-bottom:1rem;">
        <?php foreach ($errors as $err): ?>
            <div class="flash flash-danger" style="border-radius:var(--radius-sm); margin-bottom:0.5rem;"><?= sanitize($err) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ─── Profile info form ────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-user-edit" style="font-size:1.2rem; color:var(--primary);"></i>
            <div class="user-info"><span class="username">Editar perfil</span></div>
        </div>
        <form method="POST" enctype="multipart/form-data" style="padding:1rem;">
            <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
            <input type="hidden" name="action" value="save_profile">

            <div class="form-row">
                <div class="form-group">
                    <label>Avatar</label>
                    <div style="display:flex; align-items:center; gap:0.8rem; margin-bottom:0.5rem;">
                        <img src="<?= avatarUrl($user['avatar']) ?>" alt="" style="width:60px;height:60px;border-radius:50%;object-fit:cover;">
                        <input type="file" name="avatar" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="form-group">
                    <label>Foto de portada</label>
                    <input type="file" name="cover_photo" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="full_name">Nombre completo</label>
                    <input type="text" name="full_name" id="full_name" class="form-control"
                           value="<?= sanitize($user['full_name']) ?>">
                </div>
                <div class="form-group">
                    <label for="username">Nombre de usuario *</label>
                    <input type="text" name="username" id="username" class="form-control"
                           value="<?= sanitize($user['username']) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label for="email">Email *</label>
                <input type="email" name="email" id="email" class="form-control"
                       value="<?= sanitize($user['email']) ?>" required>
            </div>

            <div class="form-group">
                <label for="bio">Biografia</label>
                <textarea name="bio" id="bio" class="form-control" rows="3"><?= sanitize($user['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="location">Ubicacion</label>
                    <input type="text" name="location" id="location" class="form-control"
                           value="<?= sanitize($user['location']) ?>">
                </div>
                <div class="form-group">
                    <label for="website">Sitio web</label>
                    <input type="url" name="website" id="website" class="form-control"
                           value="<?= sanitize($user['website']) ?>" placeholder="https://">
                </div>
            </div>

            <div class="form-group">
                <label for="phone">Telefono</label>
                <input type="tel" name="phone" id="phone" class="form-control"
                       value="<?= sanitize($user['phone']) ?>">
            </div>

            <button type="submit" class="btn btn-primary btn-block">
                <i class="fas fa-save"></i> Guardar cambios
            </button>
        </form>
    </div>

    <!-- ─── Change password ──────────────────────────────── -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-lock" style="font-size:1.2rem; color:var(--primary);"></i>
            <div class="user-info"><span class="username">Cambiar contrasena</span></div>
        </div>
        <form method="POST" style="padding:1rem;">
            <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="current_password">Contrasena actual</label>
                <input type="password" name="current_password" id="current_password" class="form-control" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="new_password">Nueva contrasena</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirmar contrasena</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                </div>
            </div>

            <button type="submit" class="btn btn-outline btn-block">
                <i class="fas fa-key"></i> Cambiar contrasena
            </button>
        </form>
    </div>

    <!-- ─── Pets management ──────────────────────────────── -->
    <div id="pets" class="card">
        <div class="card-header">
            <i class="fas fa-paw" style="font-size:1.2rem; color:var(--primary);"></i>
            <div class="user-info"><span class="username">Mis mascotas</span></div>
        </div>
        <div style="padding:1rem;">

            <!-- Existing pets -->
            <?php if (!empty($myPets)): ?>
            <div class="pets-grid" style="margin-bottom:1.5rem;">
                <?php foreach ($myPets as $pet): ?>
                <div class="pet-card">
                    <img src="<?= petPhotoUrl($pet['photo']) ?>" alt="<?= sanitize($pet['name']) ?>">
                    <h4><?= sanitize($pet['name']) ?></h4>
                    <div class="species"><?= sanitize($pet['species']) ?><?php if ($pet['breed']): ?> &middot; <?= sanitize($pet['breed']) ?><?php endif; ?></div>
                    <div style="padding:0.5rem; display:flex; gap:0.3rem; justify-content:center;">
                        <a href="?edit_pet=<?= $pet['id'] ?>#pets" class="btn btn-sm btn-outline"><i class="fas fa-edit"></i></a>
                        <a href="?delete_pet=<?= $pet['id'] ?>&token=<?= generateCsrf() ?>" class="btn btn-sm btn-danger"
                           onclick="return confirm('Eliminar a <?= sanitize($pet['name']) ?>?')"><i class="fas fa-trash"></i></a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Add / Edit pet form -->
            <h4 style="margin-bottom:0.8rem;">
                <?= $editPet ? 'Editar mascota: ' . sanitize($editPet['name']) : 'Anadir nueva mascota' ?>
            </h4>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">
                <input type="hidden" name="action" value="save_pet">
                <input type="hidden" name="pet_id" value="<?= $editPet ? $editPet['id'] : 0 ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label>Nombre *</label>
                        <input type="text" name="pet_name" class="form-control"
                               value="<?= sanitize($editPet['name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Especie *</label>
                        <select name="pet_species" class="form-control" required>
                            <option value="">-- Seleccionar --</option>
                            <?php
                            $speciesOptions = ['perro','gato','ave','reptil','pez','roedor','otro'];
                            foreach ($speciesOptions as $sp):
                                $sel = (($editPet['species'] ?? '') === $sp) ? 'selected' : '';
                            ?>
                                <option value="<?= $sp ?>" <?= $sel ?>><?= ucfirst($sp) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Raza</label>
                        <input type="text" name="pet_breed" class="form-control"
                               value="<?= sanitize($editPet['breed'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Foto</label>
                        <input type="file" name="pet_photo" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Edad (anos)</label>
                        <input type="number" name="pet_age_years" class="form-control" min="0" max="50"
                               value="<?= (int)($editPet['age_years'] ?? 0) ?>">
                    </div>
                    <div class="form-group">
                        <label>Edad (meses)</label>
                        <input type="number" name="pet_age_months" class="form-control" min="0" max="11"
                               value="<?= (int)($editPet['age_months'] ?? 0) ?>">
                    </div>
                    <div class="form-group">
                        <label>Peso (kg)</label>
                        <input type="number" name="pet_weight" class="form-control" min="0" step="0.1"
                               value="<?= sanitize($editPet['weight_kg'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Bio de la mascota</label>
                    <textarea name="pet_bio" class="form-control" rows="2"><?= sanitize($editPet['bio'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-<?= $editPet ? 'save' : 'plus' ?>"></i>
                    <?= $editPet ? 'Guardar cambios' : 'Anadir mascota' ?>
                </button>
                <?php if ($editPet): ?>
                    <a href="<?= SITE_URL ?>/profile/edit.php#pets" class="btn btn-secondary btn-block" style="margin-top:0.5rem;">Cancelar</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
