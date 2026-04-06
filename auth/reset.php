<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$token = $_GET['token'] ?? '';
$errors = [];

if (empty($token)) {
    flashMessage('danger', 'Enlace de recuperacion invalido.');
    redirect(SITE_URL . '/auth/recover.php');
}

$db = getDB();
$stmt = $db->prepare('SELECT id, email FROM users WHERE reset_token = ? AND reset_token_expiry > NOW() LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    flashMessage('danger', 'El enlace ha expirado o no es valido. Solicita uno nuevo.');
    redirect(SITE_URL . '/auth/recover.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad invalido.';
    }

    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 6) {
        $errors['password'] = 'La contrasena debe tener al menos 6 caracteres.';
    }

    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Las contrasenas no coinciden.';
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_token_expiry = NULL WHERE id = ?');
        $stmt->execute([$hashedPassword, $user['id']]);

        flashMessage('success', 'Contrasena actualizada correctamente. Ya puedes iniciar sesion.');
        redirect(SITE_URL . '/auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contrasena - SocialPets</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: #fafafa;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #262626;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .page-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px;
            width: 100%;
            max-width: 350px;
        }

        .card {
            background: #fff;
            border: 1px solid #dbdbdb;
            border-radius: 4px;
            padding: 40px;
            width: 100%;
            margin-bottom: 10px;
        }

        .card-secondary {
            background: #fff;
            border: 1px solid #dbdbdb;
            border-radius: 4px;
            padding: 20px;
            width: 100%;
            text-align: center;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .card-secondary a {
            color: #FF6B35;
            font-weight: 600;
            text-decoration: none;
        }

        .card-secondary a:hover {
            text-decoration: underline;
        }

        .lock-icon {
            text-align: center;
            margin-bottom: 16px;
        }

        .lock-icon .icon-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 96px;
            height: 96px;
            border: 3px solid #262626;
            border-radius: 50%;
            font-size: 42px;
            color: #262626;
        }

        .page-title {
            text-align: center;
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .page-subtitle {
            text-align: center;
            font-size: 14px;
            color: #8e8e8e;
            line-height: 1.5;
            margin-bottom: 20px;
        }

        .page-subtitle strong {
            color: #262626;
        }

        .form-group {
            position: relative;
            margin-bottom: 6px;
        }

        .form-group input {
            width: 100%;
            padding: 14px 12px 8px;
            font-size: 12px;
            background: #fafafa;
            border: 1px solid #dbdbdb;
            border-radius: 4px;
            outline: none;
            transition: border-color 0.15s;
            color: #262626;
        }

        .form-group input:focus {
            border-color: #a8a8a8;
        }

        .form-group input::placeholder {
            color: #8e8e8e;
            font-size: 12px;
        }

        .form-group .error-text {
            display: block;
            color: #ed4956;
            font-size: 12px;
            margin: 4px 0 2px 4px;
        }

        .btn-primary {
            width: 100%;
            padding: 10px;
            margin-top: 10px;
            background: #FF6B35;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-primary:hover {
            background: #e55a28;
        }

        .alert {
            background: #fff3f0;
            border: 1px solid #ed4956;
            color: #ed4956;
            padding: 10px 14px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 12px;
            text-align: center;
        }

        .footer-text {
            text-align: center;
            font-size: 12px;
            color: #8e8e8e;
            margin-top: 24px;
        }

        @media (max-width: 400px) {
            .card { padding: 24px 16px; }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="card">
            <div class="lock-icon">
                <div class="icon-circle"><i class="fas fa-key"></i></div>
            </div>

            <h1 class="page-title">Crear nueva contrasena</h1>
            <p class="page-subtitle">Introduce tu nueva contrasena para <strong><?= sanitize($user['email']) ?></strong></p>

            <?php if (!empty($errors) && isset($errors[0])): ?>
                <div class="alert">
                    <?php foreach ($errors as $key => $err): ?>
                        <?php if (is_int($key)): ?><p><?= sanitize($err) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="?token=<?= sanitize($token) ?>" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                <div class="form-group">
                    <input type="password" name="password"
                           placeholder="Nueva contrasena (min. 6 caracteres)" required autofocus>
                    <?php if (isset($errors['password'])): ?>
                        <span class="error-text"><?= sanitize($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <input type="password" name="confirm_password"
                           placeholder="Confirmar nueva contrasena" required>
                    <?php if (isset($errors['confirm_password'])): ?>
                        <span class="error-text"><?= sanitize($errors['confirm_password']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Restablecer contrasena</button>
            </form>
        </div>

        <div class="card-secondary">
            <a href="<?= SITE_URL ?>/auth/login.php">Volver a inicio de sesion</a>
        </div>

        <div class="footer-text">SocialPets &copy; 2026</div>
    </div>
</body>
</html>
