<?php

/**
 * DIAGNÓSTICO DE PROBLEMAS DE LOGIN
 */

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

echo "<h2>DIAGNÓSTICO DEL SISTEMA</h2>";
echo "<hr>";

// 1. Verificar archivos críticos
echo "<h4>1. Verificando archivos críticos...</h4>";
$archivos = [
    'config/config.php',
    'includes/header.php',
    'includes/footer.php',
    'login.php',
    'index.php'
];

foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        echo "✓ $archivo existe<br>";
    } else {
        echo "✗ $archivo NO existe<br>";
    }
}

echo "<hr>";

// 2. Verificar configuración
echo "<h4>2. Verificando configuración...</h4>";
include 'config/config.php';

echo "SITE_NAME: " . SITE_NAME . "<br>";
echo "SITE_URL: " . SITE_URL . "<br>";
echo "DB_HOST: " . DB_HOST . "<br>";
echo "DB_NAME: " . DB_NAME . "<br>";

echo "<hr>";

// 3. Probar conexión a BD
echo "<h4>3. Probando conexión a BD...</h4>";
try {
    $conn = conectar_db();
    echo "✓ Conexión a BD exitosa<br>";

    // Verificar tabla usuarios
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM usuarios");
    $row = mysqli_fetch_assoc($result);
    echo "✓ Tabla 'usuarios' contiene " . $row['count'] . " registros<br>";

    // Verificar tabla roles
    $result = mysqli_query($conn, "SELECT COUNT(*) as count FROM roles");
    $row = mysqli_fetch_assoc($result);
    echo "✓ Tabla 'roles' contiene " . $row['count'] . " registros<br>";

    cerrar_db($conn);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "<br>";
}

echo "<hr>";

// 4. Verificar funciones
echo "<h4>4. Verificando funciones de sesión...</h4>";
echo "esta_logueado(): " . (esta_logueado() ? "true" : "false") . "<br>";
echo "Session status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";

// Mostrar contenido de $_SESSION
echo "<h4>5. Contenido de \$_SESSION:</h4>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<hr>";
echo "<h4>6. Instrucciones para probar el login:</h4>";
echo "Usuario: <code>admin</code><br>";
echo "Contraseña: <code>admin123</code><br>";
echo "<br>";
echo "Si ves este diagnóstico, el servidor PHP está funcionando correctamente.<br>";
echo "Intenta iniciar sesión en: <a href='login.php'>login.php</a>";
