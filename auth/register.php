<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$errors = [];
$old = ['username' => '', 'email' => '', 'full_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad invalido. Recarga la pagina.';
    }

    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $password = $_POST['password'] ?? '';

    $old = compact('username', 'email', 'full_name');

    if (empty($email)) {
        $errors['email'] = 'El email es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'El email no es valido.';
    }

    if (empty($full_name)) {
        $errors['full_name'] = 'El nombre completo es obligatorio.';
    }

    if (empty($username)) {
        $errors['username'] = 'El nombre de usuario es obligatorio.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
        $errors['username'] = 'El usuario debe tener 3-30 caracteres (letras, numeros, _).';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'La contrasena debe tener al menos 6 caracteres.';
    }

    if (empty($errors)) {
        $db = getDB();

        $stmt = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors['username'] = 'Ese nombre de usuario ya esta en uso.';
        }

        $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors['email'] = 'Ese email ya esta registrado.';
        }
    }

    if (empty($errors)) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $db->prepare('INSERT INTO users (username, email, full_name, password, created_at) VALUES (?, ?, ?, ?, NOW())');
        $stmt->execute([$username, $email, $full_name, $hashedPassword]);

        $userId = (int)$db->lastInsertId();

        $_SESSION['user_id'] = $userId;
        flashMessage('success', 'Bienvenido a SocialPets, ' . $full_name . '!');
        redirect(SITE_URL . '/');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - SocialPets</title>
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

        .logo {
            text-align: center;
            margin-bottom: 4px;
        }

        .logo-icon {
            font-size: 42px;
            color: #FF6B35;
            margin-bottom: 6px;
        }

        .logo-text {
            font-family: 'Georgia', 'Times New Roman', serif;
            font-size: 36px;
            font-weight: 400;
            font-style: italic;
            color: #262626;
            letter-spacing: -1px;
        }

        .tagline {
            text-align: center;
            color: #8e8e8e;
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 20px;
            line-height: 1.4;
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

        .btn-primary:disabled {
            background: #FFAA85;
            cursor: default;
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

        .btn-google {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            padding: 10px;
            background: #fff;
            color: #385898;
            border: 1px solid #dbdbdb;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }

        .btn-google:hover {
            background: #f0f0f0;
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

        .terms-text {
            text-align: center;
            font-size: 11px;
            color: #8e8e8e;
            margin-top: 14px;
            line-height: 1.5;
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
            <div class="logo">
                <div class="logo-icon"><i class="fas fa-paw"></i></div>
                <div class="logo-text">SocialPets</div>
            </div>

            <p class="tagline">La red social para amantes de las mascotas</p>

            <button class="btn-google" onclick="alert('Proximamente')">
                <i class="fab fa-google"></i> Registrarse con Google
            </button>

            <div class="divider"><span>O</span></div>

            <?php if (!empty($errors) && isset($errors[0])): ?>
                <div class="alert">
                    <?php foreach ($errors as $key => $err): ?>
                        <?php if (is_int($key)): ?><p><?= sanitize($err) ?></p><?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                <div class="form-group">
                    <input type="email" name="email" value="<?= sanitize($old['email']) ?>"
                           placeholder="Correo electronico" required autofocus>
                    <?php if (isset($errors['email'])): ?>
                        <span class="error-text"><?= sanitize($errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <input type="text" name="full_name" value="<?= sanitize($old['full_name']) ?>"
                           placeholder="Nombre completo" required>
                    <?php if (isset($errors['full_name'])): ?>
                        <span class="error-text"><?= sanitize($errors['full_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <input type="text" name="username" value="<?= sanitize($old['username']) ?>"
                           placeholder="Nombre de usuario" required>
                    <?php if (isset($errors['username'])): ?>
                        <span class="error-text"><?= sanitize($errors['username']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <input type="password" name="password"
                           placeholder="Contrasena" required>
                    <?php if (isset($errors['password'])): ?>
                        <span class="error-text"><?= sanitize($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Registrarse</button>
            </form>

            <p class="terms-text">
                Al registrarte aceptas nuestras Condiciones y Politica de privacidad.
            </p>
        </div>

        <div class="card-secondary">
            Tienes cuenta? <a href="<?= SITE_URL ?>/auth/login.php">Inicia sesion</a>
        </div>

        <div class="footer-text">SocialPets &copy; 2026</div>
    </div>
</body>
</html>
