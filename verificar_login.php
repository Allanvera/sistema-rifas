<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 Verificación de Sistema de Login</h1>";
echo "<hr>";

// Conectar a la base de datos
$conn = mysqli_connect('localhost', 'root', '', 'bingo');

if (!$conn) {
    die("<p style='color: red;'>❌ Error de conexión: " . mysqli_connect_error() . "</p>");
}

echo "<h2>✅ Conexión a Base de Datos: OK</h2>";

// Verificar usuario admin
$sql = "SELECT id, nombre, nombre_usuario, email, rol_id, activo, contrasena FROM usuarios WHERE nombre_usuario = 'admin'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);
    
    echo "<h2>✅ Usuario 'admin' encontrado</h2>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Valor</th></tr>";
    echo "<tr><td>ID</td><td>{$user['id']}</td></tr>";
    echo "<tr><td>Nombre</td><td>{$user['nombre']}</td></tr>";
    echo "<tr><td>Usuario</td><td><strong>{$user['nombre_usuario']}</strong></td></tr>";
    echo "<tr><td>Email</td><td>{$user['email']}</td></tr>";
    echo "<tr><td>Rol ID</td><td>{$user['rol_id']}</td></tr>";
    echo "<tr><td>Activo</td><td>" . ($user['activo'] ? '✅ Sí' : '❌ No') . "</td></tr>";
    echo "</table>";
    
    // Verificar contraseña
    echo "<h2>🔐 Verificación de Contraseña</h2>";
    
    $password_test = 'admin123';
    
    if (password_verify($password_test, $user['contrasena'])) {
        echo "<p style='color: green; font-size: 20px; font-weight: bold;'>✅ ¡CONTRASEÑA CORRECTA!</p>";
        echo "<p>La contraseña '<strong>admin123</strong>' funciona correctamente.</p>";
    } else {
        echo "<p style='color: red; font-size: 20px; font-weight: bold;'>❌ CONTRASEÑA INCORRECTA</p>";
        echo "<p>Actualizando contraseña...</p>";
        
        $nuevo_hash = password_hash($password_test, PASSWORD_DEFAULT);
        $sql_update = "UPDATE usuarios SET contrasena = ? WHERE nombre_usuario = 'admin'";
        $stmt = mysqli_prepare($conn, $sql_update);
        mysqli_stmt_bind_param($stmt, "s", $nuevo_hash);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "<p style='color: green;'>✅ Contraseña actualizada correctamente</p>";
        } else {
            echo "<p style='color: red;'>❌ Error al actualizar contraseña</p>";
        }
        mysqli_stmt_close($stmt);
    }
    
} else {
    echo "<p style='color: red;'>❌ Usuario 'admin' NO encontrado</p>";
}

mysqli_close($conn);

echo "<hr>";
echo "<h2>📋 Instrucciones</h2>";
echo "<div style='background: #e3f2fd; padding: 20px; border-radius: 10px; border-left: 5px solid #2196F3;'>";
echo "<h3>🔑 Credenciales de Acceso:</h3>";
echo "<ul style='font-size: 18px;'>";
echo "<li><strong>Usuario:</strong> <code style='background: #fff; padding: 5px 10px; border-radius: 5px;'>admin</code></li>";
echo "<li><strong>Contraseña:</strong> <code style='background: #fff; padding: 5px 10px; border-radius: 5px;'>admin123</code></li>";
echo "</ul>";
echo "<p style='color: #d32f2f; font-weight: bold;'>⚠️ IMPORTANTE: NO uses el email, usa solo 'admin' como usuario</p>";
echo "</div>";

echo "<hr>";
echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='login.php' style='display: inline-block; padding: 15px 30px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; font-size: 18px; font-weight: bold;'>";
echo "🚀 IR A LOGIN";
echo "</a>";
echo "</div>";
?>

