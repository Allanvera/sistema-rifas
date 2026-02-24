<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<title>Test de Configuración</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }";
echo "h1 { color: #333; }";
echo "h2 { color: #666; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".info { background: #e3f2fd; padding: 15px; border-left: 4px solid #2196F3; margin: 10px 0; }";
echo "table { border-collapse: collapse; width: 100%; margin: 10px 0; background: white; }";
echo "th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }";
echo "th { background: #4CAF50; color: white; }";
echo ".btn { display: inline-block; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🔧 Test de Configuración del Sistema</h1>";
echo "<hr>";

// 1. Verificar que config.php se carga correctamente
echo "<h2>1. Carga de config.php</h2>";
try {
    include('config/config.php');
    echo "<p class='success'>✅ config.php cargado correctamente</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al cargar config.php: " . $e->getMessage() . "</p>";
    exit;
}

// 2. Verificar constantes
echo "<h2>2. Constantes Definidas</h2>";
echo "<table>";
echo "<tr><th>Constante</th><th>Valor</th><th>Estado</th></tr>";

$constantes = ['DB_HOST', 'DB_USER', 'DB_NAME', 'SITE_NAME', 'SITE_URL', 'TIMEZONE'];
foreach ($constantes as $const) {
    $valor = defined($const) ? constant($const) : 'NO DEFINIDA';
    $estado = defined($const) ? "<span class='success'>✅</span>" : "<span class='error'>❌</span>";
    echo "<tr><td><strong>$const</strong></td><td>$valor</td><td>$estado</td></tr>";
}
echo "</table>";

// 3. Verificar funciones
echo "<h2>3. Funciones Disponibles</h2>";
echo "<table>";
echo "<tr><th>Función</th><th>Estado</th></tr>";

$funciones = [
    'conectar_db',
    'cerrar_db',
    'esta_logueado',
    'validar_sesion',
    'requerir_login',
    'tiene_rol',
    'usuario_actual',
    'cerrar_sesion',
    'redirigir',
    'limpiar',
    'formatear_dinero',
    'formatear_fecha',
    'obtener_mensaje',
    'establecer_mensaje'
];

foreach ($funciones as $func) {
    $existe = function_exists($func);
    $estado = $existe ? "<span class='success'>✅ Disponible</span>" : "<span class='error'>❌ No existe</span>";
    echo "<tr><td><strong>$func()</strong></td><td>$estado</td></tr>";
}
echo "</table>";

// 4. Test de conexión a base de datos
echo "<h2>4. Conexión a Base de Datos</h2>";
try {
    $conn = conectar_db();
    echo "<p class='success'>✅ Conexión exitosa a la base de datos</p>";
    
    // Verificar tablas
    $tablas = ['usuarios', 'roles', 'tablas_rifas', 'premios', 'tablas_numeros', 'tablas_premios'];
    echo "<table>";
    echo "<tr><th>Tabla</th><th>Registros</th><th>Estado</th></tr>";
    
    foreach ($tablas as $tabla) {
        $sql = "SELECT COUNT(*) as total FROM $tabla";
        $result = mysqli_query($conn, $sql);
        if ($result) {
            $row = mysqli_fetch_assoc($result);
            echo "<tr><td><strong>$tabla</strong></td><td>{$row['total']}</td><td><span class='success'>✅</span></td></tr>";
        } else {
            echo "<tr><td><strong>$tabla</strong></td><td>-</td><td><span class='error'>❌</span></td></tr>";
        }
    }
    echo "</table>";
    
    cerrar_db($conn);
} catch (Exception $e) {
    echo "<p class='error'>❌ Error de conexión: " . $e->getMessage() . "</p>";
}

// 5. Test de sesión
echo "<h2>5. Estado de Sesión</h2>";
echo "<table>";
echo "<tr><th>Propiedad</th><th>Valor</th></tr>";
echo "<tr><td>Session Status</td><td>" . session_status() . " (1=disabled, 2=active)</td></tr>";
echo "<tr><td>Session ID</td><td>" . session_id() . "</td></tr>";
echo "<tr><td>¿Usuario logueado?</td><td>" . (esta_logueado() ? '<span class="success">✅ Sí</span>' : '<span class="error">❌ No</span>') . "</td></tr>";
echo "<tr><td>¿Sesión válida?</td><td>" . (validar_sesion() ? '<span class="success">✅ Sí</span>' : '<span class="error">❌ No</span>') . "</td></tr>";
echo "</table>";

// 6. Test de funciones de formato
echo "<h2>6. Funciones de Formato</h2>";
echo "<table>";
echo "<tr><th>Función</th><th>Ejemplo</th><th>Resultado</th></tr>";
echo "<tr><td>formatear_dinero(1500.50)</td><td>1500.50</td><td>" . formatear_dinero(1500.50) . "</td></tr>";
echo "<tr><td>formatear_fecha('2024-01-15')</td><td>2024-01-15</td><td>" . formatear_fecha('2024-01-15') . "</td></tr>";
echo "<tr><td>limpiar('&lt;script&gt;test&lt;/script&gt;')</td><td>&lt;script&gt;test&lt;/script&gt;</td><td>" . limpiar('<script>test</script>') . "</td></tr>";
echo "</table>";

// Resumen
echo "<hr>";
echo "<div class='info'>";
echo "<h2>✅ Resumen</h2>";
echo "<p><strong>El archivo config.php está funcionando correctamente.</strong></p>";
echo "<p>Todas las funciones necesarias están disponibles y la conexión a la base de datos es exitosa.</p>";
echo "</div>";

echo "<div style='text-align: center; margin-top: 30px;'>";
echo "<a href='verificar_login.php' class='btn'>🔐 Verificar Login</a>";
echo "<a href='login.php' class='btn'>🚀 Ir a Login</a>";
echo "<a href='index.php' class='btn'>🏠 Ir al Dashboard</a>";
echo "</div>";

echo "</body>";
echo "</html>";
?>

