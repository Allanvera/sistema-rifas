<?php

/**
 * LOGIN MEJORADO CON DEBUGGING
 */
include('config/config.php');

// Si ya está logueado, redirigir al inicio
if (esta_logueado()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_usuario = limpiar($_POST['nombre_usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (empty($nombre_usuario) || empty($contrasena)) {
        $error = 'Por favor complete todos los campos';
    } else {
        // Conectar a la base de datos
        $conn = conectar_db();

        // Preparar consulta
        $sql = "SELECT u.*, r.nombre as rol_nombre 
                FROM usuarios u 
                INNER JOIN roles r ON u.rol_id = r.id 
                WHERE u.nombre_usuario = ? AND u.activo = 1";

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            $error = 'Error en la consulta: ' . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($stmt, "s", $nombre_usuario);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) == 1) {
                $user = mysqli_fetch_assoc($result);

                // Verificar contraseña
                if (password_verify($contrasena, $user['contrasena'])) {
                    // Login exitoso - Guardar datos en sesión
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['nombre'] = $user['nombre'];
                    $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
                    $_SESSION['rol_id'] = $user['rol_id'];
                    $_SESSION['rol_nombre'] = $user['rol_nombre'];
                    $_SESSION['email'] = $user['email'];

                    // Regenerar ID de sesión para seguridad
                    session_regenerate_id(true);

                    establecer_mensaje('success', '¡Bienvenido ' . $user['nombre'] . '!');

                    mysqli_stmt_close($stmt);
                    cerrar_db($conn);

                    // Redirigir al dashboard
                    header('Location: ' . SITE_URL . '/index.php');
                    exit;
                } else {
                    $error = 'Contraseña incorrecta';
                }
            } else {
                $error = 'Usuario no encontrado o inactivo';
            }

            mysqli_stmt_close($stmt);
        }
        cerrar_db($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Iniciar Sesión - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" ; />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" ; />
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }

        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 30px;
            text-align: center;
        }

        .login-header i {
            font-size: 4rem;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <i class="bi bi-ticket-perforated"></i>
                        <h2 class="mb-0"><?php echo SITE_NAME; ?></h2>
                        <p class="mb-0">Inicia sesión para continuar</p>
                    </div>

                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Usuario</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                                    <input type="text" class="form-control" name="nombre_usuario"
                                        placeholder="Ingrese su usuario" required autofocus
                                        value="<?php echo isset($_POST['nombre_usuario']) ? htmlspecialchars($_POST['nombre_usuario']) : ''; ?>">
                                </div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Contraseña</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" name="contrasena"
                                        id="contrasena" placeholder="Ingrese su contraseña" required />
                                    <button class="btn btn-outline-secondary" type="button"
                                        onclick="togglePassword()">
                                        <i class="bi bi-eye" id="toggleIcon"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">
                                <i class="bi bi-box-arrow-in-right"></i> Iniciar Sesión
                            </button>
                        </form>

                        <div class="alert alert-info mb-0">
                            <small>
                                <i class="bi bi-info-circle"></i> <strong>Credenciales por defecto:</strong><br>
                                Usuario: <code>admin</code> / Contraseña: <code>admin123</code>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const input = document.getElementById('contrasena');
            const icon = document.getElementById('toggleIcon');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>

</html>