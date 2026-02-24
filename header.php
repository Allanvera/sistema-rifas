<?php
if (!defined('DB_HOST')) {
    include(__DIR__ . '/../config/config.php');
}

// Requerir login y obtener información del usuario
requerir_login();
$usuario = usuario_actual();

// Validar que el usuario está correctamente autenticado
if (!$usuario || !isset($usuario['user_id'])) {
    // Destruir sesión corrupta
    $_SESSION = array();
    session_destroy();
    redirigir('login.php');
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" />

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css" />
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo SITE_URL; ?>/index.php">
                <i class="bi bi-ticket-perforated"></i> <?php echo SITE_NAME; ?>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/index.php">
                            <i class="bi bi-house"></i> Inicio
                        </a>
                    </li>

                    <?php if (tiene_rol('Administrador')): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="bi bi-gear"></i> Administración
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/rifas.php">
                                        <i class="bi bi-ticket"></i> Rifas
                                    </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/premios.php">
                                        <i class="bi bi-trophy"></i> Premios
                                    </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/usuarios.php">
                                        <i class="bi bi-people"></i> Usuarios
                                    </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/clientes.php">
                                        <i class="bi bi-person-lines-fill"></i> Clientes
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/sorteos.php">
                                        <i class="bi bi-shuffle"></i> Sorteos
                                    </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/pages/admin/reportes.php">
                                        <i class="bi bi-file-earmark-bar-graph"></i> Reportes
                                    </a></li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <?php if (tiene_rol('Vendedor') || tiene_rol('Administrador')): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/pages/vendedor/vender.php">
                                <i class="bi bi-cart"></i> Vender Números
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> <?php echo $usuario['nombre']; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text">
                                    <small class="text-muted">Rol: <?php echo $usuario['rol_nombre']; ?></small>
                                </span></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>/logout.php">
                                    <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                                </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="py-4">
        <div class="container-fluid">
            <?php
            // Mostrar mensajes flash
            $success = obtener_mensaje('success');
            $error = obtener_mensaje('error');
            $warning = obtener_mensaje('warning');
            $info = obtener_mensaje('info');

            if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($warning): ?>
                <div class="alert alert-warning alert-dismissible fade show">
                    <i class="bi bi-exclamation-circle"></i> <?php echo $warning; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($info): ?>
                <div class="alert alert-info alert-dismissible fade show">
                    <i class="bi bi-info-circle"></i> <?php echo $info; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>