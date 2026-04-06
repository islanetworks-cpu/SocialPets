<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/');
}

$errors = [];
$oldLogin = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Token de seguridad invalido.';
    }

    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $oldLogin = $login;

    if (empty($login)) {
        $errors['login'] = 'Introduce tu email o nombre de usuario.';
    }
    if (empty($password)) {
        $errors['password'] = 'Introduce tu contrasena.';
    }

    if (empty($errors)) {
        $db = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];

            if ($remember) {
                $lifetime = 60 * 60 * 24 * 30;
                session_set_cookie_params($lifetime);
                ini_set('session.gc_maxlifetime', $lifetime);
            }

            $stmt = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
            $stmt->execute([$user['id']]);

            flashMessage('success', 'Bienvenido de nuevo, ' . $user['full_name'] . '!');
            redirect(SITE_URL . '/');
        } else {
            $errors['login'] = 'Credenciales incorrectas.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesion - SocialPets</title>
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
            margin-bottom: 16px;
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

        .password-wrapper {
            position: relative;
        }

        .password-wrapper input {
            padding-right: 60px;
        }

        .toggle-password {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #262626;
            font-size: 13px;
            font-weight: 600;
            padding: 4px;
        }

        .toggle-password:hover {
            color: #8e8e8e;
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

        .forgot-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            font-size: 12px;
            color: #00376b;
            text-decoration: none;
        }

        .forgot-link:hover {
            text-decoration: underline;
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

            <?php if (!empty($errors) && isset($errors[0])): ?>
                <div class="alert">
                    <?php foreach ($errors as $key => $err): ?>
                        <?php if (is_int($key)): ?>
                            <p><?= sanitize($err) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (isset($errors['login']) && $errors['login'] === 'Credenciales incorrectas.'): ?>
                <div class="alert"><?= sanitize($errors['login']) ?></div>
            <?php endif; ?>

            <form method="POST" action="" novalidate>
                <input type="hidden" name="csrf_token" value="<?= generateCsrf() ?>">

                <div class="form-group">
                    <input type="text" name="login" value="<?= sanitize($oldLogin) ?>"
                           placeholder="Correo electronico o usuario" required autofocus>
                    <?php if (isset($errors['login']) && $errors['login'] !== 'Credenciales incorrectas.'): ?>
                        <span class="error-text"><?= sanitize($errors['login']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password"
                               placeholder="Contrasena" required>
                        <button type="button" class="toggle-password" onclick="togglePass()">
                            <i class="fas fa-eye" id="eye-icon"></i>
                        </button>
                    </div>
                    <?php if (isset($errors['password'])): ?>
                        <span class="error-text"><?= sanitize($errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Iniciar sesion</button>
            </form>

            <div class="divider"><span>O</span></div>

            <button class="btn-google" onclick="alert('Proximamente')">
                <i class="fab fa-google"></i> Iniciar con Google
            </button>

            <a href="<?= SITE_URL ?>/auth/recover.php" class="forgot-link">Olvidaste tu contrasena?</a>
        </div>

        <div class="card-secondary">
            No tienes cuenta? <a href="<?= SITE_URL ?>/auth/register.php">Registrate</a>
        </div>

        <div class="footer-text">SocialPets &copy; 2026</div>
    </div>

    <script>
        function togglePass() {
            var input = document.getElementById('password');
            var icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>
