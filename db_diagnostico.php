<?php
/**
 * Script diagnóstico de base de datos
 * Accede a la DB usando config/config.php y muestra tablas y filas (máx 5)
 */
include __DIR__ . '/config/config.php';

// Intentar conectar
$conn = conectar_db();

echo '<h2>Diagnóstico de base de datos: ' . htmlspecialchars(DB_NAME) . '</h2>';

$res = mysqli_query($conn, 'SHOW TABLES');
if (!$res) {
    echo '<p style="color:red;">Error al listar tablas: ' . htmlspecialchars(mysqli_error($conn)) . '</p>';
    exit;
}

$tables = [];
while ($row = mysqli_fetch_row($res)) {
    $tables[] = $row[0];
}

if (count($tables) === 0) {
    echo '<p>No se encontraron tablas en la base de datos.</p>';
    exit;
}

foreach ($tables as $t) {
    $cntRes = mysqli_query($conn, "SELECT COUNT(*) as c FROM `" . $t . "`");
    $count = ($cntRes && ($r = mysqli_fetch_assoc($cntRes))) ? intval($r['c']) : 0;
    echo '<h3>' . htmlspecialchars($t) . ' (' . $count . ' filas)</h3>';

    $sample = mysqli_query($conn, "SELECT * FROM `" . $t . "` LIMIT 5");
    if ($sample && mysqli_num_rows($sample) > 0) {
        echo '<table border="1" cellpadding="6" cellspacing="0">';
        // cabeceras
        echo '<thead><tr>';
        $fields = [];
        $meta = mysqli_fetch_fields($sample);
        foreach ($meta as $f) {
            $fields[] = $f->name;
            echo '<th>' . htmlspecialchars($f->name) . '</th>';
        }
        echo '</tr></thead>';

        echo '<tbody>';
        mysqli_data_seek($sample, 0);
        while ($r = mysqli_fetch_assoc($sample)) {
            echo '<tr>';
            foreach ($fields as $fld) {
                echo '<td>' . htmlspecialchars((string)($r[$fld] ?? '')) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table>';
    } else {
        echo '<p>No hay filas (vacío).</p>';
    }
}

cerrar_db($conn);

echo '<p>Diagnóstico completado.</p>';

?>
