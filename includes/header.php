<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

$currentUser = currentUser();
$unreadMessages = $currentUser ? getUnreadMessages($currentUser['id']) : 0;
$unreadNotifications = $currentUser ? getUnreadNotifications($currentUser['id']) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
</head>
<body>

<!-- Barra de navegacion -->
<nav class="navbar">
    <div class="navbar-container">

        <!-- Logo -->
        <a href="<?= SITE_URL ?>" class="navbar-logo">
            <i class="fas fa-paw"></i> <?= SITE_NAME ?>
        </a>

        <!-- Hamburguesa (movil) -->
        <button class="navbar-toggle" id="navToggle" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Menu principal -->
        <div class="navbar-menu" id="navMenu">

            <?php if ($currentUser): ?>

            <!-- Buscador -->
            <form class="navbar-search" action="<?= SITE_URL ?>/search.php" method="GET">
                <input type="text" name="q" placeholder="Buscar mascotas, personas..." autocomplete="off">
                <button type="submit"><i class="fas fa-search"></i></button>
            </form>

            <!-- Enlaces -->
            <ul class="navbar-links">
                <li><a href="<?= SITE_URL ?>/" title="Feed"><i class="fas fa-home"></i> <span>Feed</span></a></li>
                <li><a href="<?= SITE_URL ?>/feed/explore.php" title="Explorar"><i class="fas fa-compass"></i> <span>Explorar</span></a></li>
                <li><a href="<?= SITE_URL ?>/shop/" title="Tienda"><i class="fas fa-store"></i> <span>Tienda</span></a></li>
                <li><a href="<?= SITE_URL ?>/forum/" title="Foro"><i class="fas fa-comments"></i> <span>Foro</span></a></li>
                <li>
                    <a href="<?= SITE_URL ?>/messages/" title="Mensajes" class="nav-badge-link">
                        <i class="fas fa-envelope"></i> <span>Mensajes</span>
                        <?php if ($unreadMessages > 0): ?>
                            <span class="badge badge-danger"><?= $unreadMessages ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>

            <!-- Notificaciones -->
            <div class="navbar-notifications">
                <a href="<?= SITE_URL ?>/notifications.php" class="nav-badge-link" title="Notificaciones">
                    <i class="fas fa-bell"></i>
                    <?php if ($unreadNotifications > 0): ?>
                        <span class="badge badge-warning"><?= $unreadNotifications ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <!-- Dropdown usuario -->
            <div class="navbar-user-dropdown" id="userDropdown">
                <button class="dropdown-toggle" id="userDropdownBtn">
                    <img src="<?= $currentUser['avatar'] ? UPLOAD_URL . 'avatars/' . sanitize($currentUser['avatar']) : SITE_URL . '/img/default-avatar.png' ?>"
                         alt="Avatar" class="avatar-small">
                    <span class="username-text"><?= sanitize($currentUser['username']) ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu" id="userDropdownMenu">
                    <a href="<?= SITE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>">
                        <i class="fas fa-user"></i> Mi perfil
                    </a>
                    <a href="<?= SITE_URL ?>/settings.php">
                        <i class="fas fa-cog"></i> Configuracion
                    </a>
                    <hr>
                    <a href="<?= SITE_URL ?>/auth/logout.php">
                        <i class="fas fa-sign-out-alt"></i> Cerrar sesion
                    </a>
                </div>
            </div>

            <?php else: ?>

            <!-- Usuario no logueado -->
            <div class="navbar-auth">
                <a href="<?= SITE_URL ?>/auth/login.php" class="btn btn-outline">Iniciar sesion</a>
                <a href="<?= SITE_URL ?>/auth/register.php" class="btn btn-primary">Registro</a>
            </div>

            <?php endif; ?>

        </div><!-- /.navbar-menu -->
    </div><!-- /.navbar-container -->
</nav>

<!-- Mensajes flash -->
<?php $flashes = getFlash(); ?>
<?php if (!empty($flashes)): ?>
<div class="flash-container">
    <?php foreach ($flashes as $flash): ?>
        <div class="flash flash-<?= sanitize($flash['type']) ?>">
            <?= sanitize($flash['message']) ?>
            <button class="flash-close">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="main-content">
