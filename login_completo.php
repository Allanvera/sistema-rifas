<?php

/**
 * LOGIN CON DEBUGGING COMPLETO
 */
ob_start(); // Iniciar buffer de salida para debug

include('config/config.php');

// Si ya está logueado, redirigir al inicio
if (esta_logueado()) {
    header('Location: ' . SITE_URL . '/index.php');
    exit;
}

$error = '';
$debug = '';

// Procesar formulario de login
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_usuario = limpiar($_POST['nombre_usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    $debug .= "1. Datos recibidos:\n";
    $debug .= "   Usuario: $nombre_usuario\n";
    $debug .= "   Contraseña: " . (strlen($contrasena) > 0 ? "✓ recibida" : "✗ vacía") . "\n\n";

    if (empty($nombre_usuario) || empty($contrasena)) {
        $error = 'Por favor complete todos los campos';
        $debug .= "✗ Campos vacíos\n";
    } else {
        try {
            // Conectar a la base de datos
            $conn = conectar_db();
            $debug .= "2. Conexión BD: ✓ exitosa\n\n";

            // Preparar consulta
            $sql = "SELECT u.*, r.nombre as rol_nombre 
                    FROM usuarios u 
                    INNER JOIN roles r ON u.rol_id = r.id 
                    WHERE u.nombre_usuario = ? AND u.activo = 1";

            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                $error = 'Error en consulta: ' . mysqli_error($conn);
                $debug .= "✗ Error al preparar statement: " . mysqli_error($conn) . "\n";
            } else {
                $debug .= "3. Statement preparado: ✓\n";

                mysqli_stmt_bind_param($stmt, "s", $nombre_usuario);
                $debug .= "4. Parámetro bindeado: ✓\n";

                mysqli_stmt_execute($stmt);
                $debug .= "5. Statement ejecutado: ✓\n";

                $result = mysqli_stmt_get_result($stmt);
                $num_rows = mysqli_num_rows($result);
                $debug .= "6. Filas encontradas: $num_rows\n\n";

                if ($num_rows == 1) {
                    $user = mysqli_fetch_assoc($result);
                    $debug .= "7. Usuario encontrado:\n";
                    $debug .= "   ID: " . $user['id'] . "\n";
                    $debug .= "   Nombre: " . $user['nombre'] . "\n";
                    $debug .= "   Rol: " . $user['rol_nombre'] . "\n";
                    $debug .= "   Hash: " . substr($user['contrasena'], 0, 30) . "...\n\n";

                    // Verificar contraseña
                    $debug .= "8. Verificando contraseña con password_verify...\n";
                    $password_check = password_verify($contrasena, $user['contrasena']);
                    $debug .= "   Resultado: " . ($password_check ? "✓ CORRECTA" : "✗ INCORRECTA") . "\n\n";

                    if ($password_check) {
                        $debug .= "9. Almacenando datos en sesión...\n";

                        // Login exitoso - Guardar datos en sesión
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['nombre'] = $user['nombre'];
                        $_SESSION['nombre_usuario'] = $user['nombre_usuario'];
                        $_SESSION['rol_id'] = $user['rol_id'];
                        $_SESSION['rol_nombre'] = $user['rol_nombre'];
                        $_SESSION['email'] = $user['email'];

                        $debug .= "   Session ID: " . session_id() . "\n";
                        $debug .= "   Usuario en sesión: " . $_SESSION['nombre_usuario'] . "\n";
                        $debug .= "   Rol en sesión: " . $_SESSION['rol_nombre'] . "\n";

                        // Regenerar ID de sesión para seguridad
                        session_regenerate_id(true);
                        $debug .= "   Session regenerada: ✓\n\n";

                        establecer_mensaje('success', '¡Bienvenido ' . $user['nombre'] . '!');
                        $debug .= "10. Mensaje de bienvenida establecido: ✓\n\n";

                        mysqli_stmt_close($stmt);
                        cerrar_db($conn);

                        $debug .= "11. Redirigiendo a index.php...\n";

                        // Guardar debug en sesión para verlo después
                        $_SESSION['debug_login'] = $debug;

                        header("Location: " . SITE_URL . "/index.php");
                        exit;
                    } else {
                        $error = 'Contraseña incorrecta';
                        $debug .= "✗ La contraseña no coincide\n";
                    }
                } else {
                    $error = 'Usuario no encontrado o inactivo';
                    $debug .= "✗ Usuario no encontrado (filas: $num_rows)\n";
                }

                mysqli_stmt_close($stmt);
            }
            cerrar_db($conn);
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
            $debug .= "✗ Excepción: " . $e->getMessage() . "\n";
        }
    }

    // Si llegamos aquí, hubo error - mostrar debug
    $_SESSION['debug_login'] = $debug;
}

// Obtener debug si existe
$debug_content = '';
if (isset($_SESSION['debug_login'])) {
    $debug_content = $_SESSION['debug_login'];
    unset($_SESSION['debug_login']);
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

        .debug-box {
            background-color: #f5f5f5;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px;
            margin-top: 15px;
            font-family: monospace;
            white-space: pre-wrap;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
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
                                <i class="bi bi-info-circle"></i> <strong>Credenciales:</strong><br>
                                Usuario: <code>admin</code> / Contraseña: <code>admin123</code>
                            </small>
                        </div>

                        <?php if ($debug_content): ?>
                            <div class="debug-box">DEBUG:
                                <?php echo htmlspecialchars($debug_content); ?>
                            </div>
                        <?php endif; ?>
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
<?php
ob_end_flush();
?>