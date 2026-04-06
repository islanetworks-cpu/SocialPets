<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$errors = [];
$success = false;
$resetLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad invalido.';
    }

    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        $errors['email'] = 'Introduce tu email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'El email no es valido.';
    }

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare('SELECT id, email FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            $token = generateToken();
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $db->prepare('UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?');
            $stmt->execute([$token, $expiry, $user['id']]);

            $resetLink = SITE_URL . '/auth/reset.php?token=' . $token;
        }

        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contrasena - SocialPets</title>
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

        .divider {
            display: flex;
            align-items: center;
            margin: 18px 0;
            gap: 16px;
        }

        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #dbdbdb;
        }

        .divider span {
            color: #8e8e8e;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .create-link {
            display: block;
            text-align: center;
            font-size: 14px;
            font-weight: 600;
            color: #FF6B35;
            text-decoration: none;
        }

        .create-link:hover {
            text-decoration: underline;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #86efac;
            color: #166534;
            padding: 12px 14px;
            border-radius: 4px;
            font-size: 13px;
            margin-bottom: 12px;
            text-align: center;
            line-height: 1.5;
        }

        .alert-info {
            background: #eff6ff;
            border: 1px solid #93c5fd;
            color: #1e40af;
            padding: 12px 14px;
            border-radius: 4px;
            font-size: 12px;
            margin-bottom: 12px;
            word-break: break-all;
        }

        .alert-info a {
            color: #1e40af;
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
                <div class="icon-circle"><i class="fas fa-lock"></i></div>
            </div>

            <h1 class="page-title">Problemas para iniciar sesion?</h1>
            <p class="page-subtitle">Introduce tu correo electronico y te enviaremos un enlace para recuperar el acceso a tu cuenta.</p>

            <?php if (!empty($errors) && isset($errors[0])): ?>
                <div class="alert">
                    <?php foreach ($errors as $key => $err): ?>
                        <?php if (is_int($key)): ?><p><?= sanitize($err) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-success">
                    Si el email esta registrado, recibiras instrucciones para restablecer tu contrasena.
                </div>

                <?php if ($resetLink): ?>
                    <div class="alert-info">
                        <p><strong>Enlace de prueba (solo desarrollo):</strong></p>
                        <p><a href="<?= sanitize($resetLink) ?>"><?= sanitize($resetLink) ?></a></p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <form method="POST" action="" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                    <div class="form-group">
                        <input type="email" name="email"
                               value="<?= sanitize($_POST['email'] ?? '') ?>"
                               placeholder="Correo electronico" required autofocus>
                        <?php if (isset($errors['email'])): ?>
                            <span class="error-text"><?= sanitize($errors['email']) ?></span>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn-primary">Enviar enlace de acceso</button>
                </form>
            <?php endif; ?>

            <div class="divider"><span>O</span></div>

            <a href="<?= SITE_URL ?>/auth/register.php" class="create-link">Crear cuenta nueva</a>
        </div>

        <div class="card-secondary">
            <a href="<?= SITE_URL ?>/auth/login.php">Volver a inicio de sesion</a>
        </div>

        <div class="footer-text">SocialPets &copy; 2026</div>
    </div>
</body>
</html>
