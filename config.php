<?php

/**
 * ARCHIVO DE CONFIGURACIÓN PRINCIPAL
 * PHP PROCEDURAL - Usando funciones
 */

// Configuración de errores (solo para desarrollo)
// En producción, cambiar a 0
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    // Configuración segura de sesión
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_start();
}

// ============================================
// CONFIGURACIÓN DE LA BASE DE DATOS
// ============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bingo');

// ============================================
// CONFIGURACIÓN DEL SITIO
// ============================================
define('SITE_NAME', 'Sistema de Rifa');
define('SITE_URL', 'http://localhost/bingo');
define('TIMEZONE', 'America/Bogota');

// Establecer zona horaria
date_default_timezone_set(TIMEZONE);

// ============================================
// FUNCIONES DE CONEXIÓN A BASE DE DATOS
// ============================================

/**
 * Conectar a la base de datos
 */
function conectar_db()
{
    // Crear conexión
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    // Verificar conexión
    if (!$conn) {
        // Mostrar error detallado en desarrollo
        error_log("Error de conexión MySQL: " . mysqli_connect_error());
        die("Error de conexión a la base de datos. Por favor, verifica tu configuración.");
    }

    // Establecer charset UTF-8
    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        error_log("Error al establecer charset: " . mysqli_error($conn));
    }

    return $conn;
}

/**
 * Cerrar conexión a la base de datos
 */
function cerrar_db($conn)
{
    if ($conn) {
        mysqli_close($conn);
    }
}

// ============================================
// FUNCIONES DE SESIÓN
// ============================================

/**
 * Verificar si el usuario está logueado
 */
function esta_logueado()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Validar sesión completa
 */
function validar_sesion()
{
    // Verificar que existan todas las variables de sesión necesarias
    $campos_requeridos = ['user_id', 'nombre', 'nombre_usuario', 'rol_id', 'rol_nombre'];

    foreach ($campos_requeridos as $campo) {
        if (!isset($_SESSION[$campo]) || empty($_SESSION[$campo])) {
            return false;
        }
    }

    return true;
}

/**
 * Requerir login - Redirige si no está logueado
 */
function requerir_login()
{
    if (!esta_logueado()) {
        // Guardar la URL actual para redirigir después del login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];

        // Redirigir a login
        header('Location: ' . SITE_URL . '/login.php');
        exit();
    }
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function tiene_rol($rol)
{
    return isset($_SESSION['rol_nombre']) && $_SESSION['rol_nombre'] === $rol;
}

/**
 * Requerir un rol específico
 */
function requerir_rol($rol)
{
    requerir_login();
    if (!tiene_rol($rol)) {
        $_SESSION['error'] = 'No tienes permisos para acceder a esta página';
        redirigir('index.php');
    }
}

/**
 * Obtener datos del usuario actual
 */
function usuario_actual()
{
    if (!esta_logueado()) {
        return null;
    }

    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'id' => $_SESSION['user_id'] ?? null,
        'nombre' => $_SESSION['nombre'] ?? '',
        'nombre_usuario' => $_SESSION['nombre_usuario'] ?? '',
        'rol_id' => $_SESSION['rol_id'] ?? null,
        'rol_nombre' => $_SESSION['rol_nombre'] ?? '',
        'email' => $_SESSION['email'] ?? ''
    ];
}

/**
 * Cerrar sesión de manera segura
 */
function cerrar_sesion()
{
    // Limpiar todas las variables de sesión
    $_SESSION = array();

    // Destruir la cookie de sesión si existe
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }

    // Destruir la sesión
    session_destroy();

    // Redirigir al login
    header('Location: ' . SITE_URL . '/login.php');
    exit();
}

// ============================================
// FUNCIONES DE UTILIDAD
// ============================================

/**
 * Redirigir a una URL
 */
function redirigir($url)
{
    // Construir URL completa
    if (strpos($url, 'http') === 0) {
        $url_completa = $url;
    } else {
        $url_completa = SITE_URL . '/' . ltrim($url, '/');
    }

    // Intentar redirección con header
    if (!headers_sent()) {
        // Grabar la sesión antes de redirigir
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        header('Location: ' . $url_completa);
        exit();
    } else {
        // Si los headers ya fueron enviados, usar JavaScript
        echo '<script type="text/javascript">';
        echo 'window.location.href="' . htmlspecialchars($url_completa, ENT_QUOTES, 'UTF-8') . '";';
        echo '</script>';
        echo '<noscript>';
        echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url_completa, ENT_QUOTES, 'UTF-8') . '" />';
        echo '</noscript>';
        exit();
    }
}

/**
 * Sanitizar entrada de datos
 */
function limpiar($data)
{
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Escapar para SQL
 */
function escapar($conn, $data)
{
    return mysqli_real_escape_string($conn, $data);
}

/**
 * Formatear número como moneda ecuatoriana (dólares)
 */
function formatear_dinero($cantidad)
{
    return '$' . number_format($cantidad, 2, '.', ',');
}

/**
 * Formatear fecha
 */
function formatear_fecha($fecha, $formato = 'd/m/Y')
{
    return date($formato, strtotime($fecha));
}

/**
 * Formatear fecha y hora
 */
function formatear_fecha_hora($fecha_hora, $formato = 'd/m/Y H:i')
{
    return date($formato, strtotime($fecha_hora));
}

/**
 * Obtener mensaje flash y eliminarlo
 */
function obtener_mensaje($tipo = 'success')
{
    if (isset($_SESSION[$tipo])) {
        $mensaje = $_SESSION[$tipo];
        unset($_SESSION[$tipo]);
        return $mensaje;
    }
    return null;
}

/**
 * Establecer mensaje flash
 */
function establecer_mensaje($tipo, $mensaje)
{
    $_SESSION[$tipo] = $mensaje;
}
