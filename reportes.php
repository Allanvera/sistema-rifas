<?php

/**
 * MÓDULO DE REPORTES
 * PHP PROCEDURAL
 */
$page_title = 'Reportes';
include('../../includes/header.php');

// Verificar que sea administrador
requerir_rol('Administrador');

// Conectar a la base de datos
$conn = conectar_db();

// Manejar eliminación de rifa (por POST)
$mensaje_exito = '';
$mensaje_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_rifa'])) {
        $rifa_id = intval($_POST['rifa_id']);
        if ($rifa_id > 0) {
                mysqli_autocommit($conn, false);
                $ok = true;
                // Eliminar premios asociados
                $stmt = mysqli_prepare($conn, "DELETE FROM tablas_premios WHERE tabla_rifa_id = ?");
                if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $rifa_id);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                } else {
                        $ok = false;
                }

                // Eliminar números asociados
                $stmt = mysqli_prepare($conn, "DELETE FROM tablas_numeros WHERE tabla_rifa_id = ?");
                if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $rifa_id);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                } else {
                        $ok = false;
                }

                // Eliminar la rifa
                $stmt = mysqli_prepare($conn, "DELETE FROM tablas_rifas WHERE id = ?");
                if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'i', $rifa_id);
                        $ok = $ok && mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                } else {
                        $ok = false;
                }

                if ($ok) {
                        mysqli_commit($conn);
                        $mensaje_exito = 'Rifa eliminada correctamente.';
                } else {
                        mysqli_rollback($conn);
                        $mensaje_error = 'Error al eliminar la rifa. Intente nuevamente.';
                }
                mysqli_autocommit($conn, true);
        } else {
                $mensaje_error = 'ID de rifa inválido.';
        }
}

// ============================================
// FILTROS
// ============================================
$filtro_rifa = isset($_GET['rifa_id']) ? $_GET['rifa_id'] : '';
$filtro_fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$filtro_fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';

// ============================================
// OBTENER RIFAS PARA FILTRO
// ============================================
$sql = "SELECT * FROM tablas_rifas ORDER BY fecha_hasta DESC";
$rifas = mysqli_query($conn, $sql);

// ============================================
// ESTADÍSTICAS GENERALES
// ============================================
$sql = "SELECT COUNT(*) as total FROM tablas_rifas";
$total_rifas = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'];

$sql = "SELECT COUNT(*) as total FROM tablas_rifas WHERE estado = 'activa'";
$rifas_activas = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'];

$sql = "SELECT COUNT(*) as total FROM tablas_numeros";
$total_numeros_vendidos = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'];

$sql = "SELECT SUM(tr.valor_numero) as total 
        FROM tablas_numeros tn
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id";
$total_recaudado = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'] ?? 0;

$sql = "SELECT COUNT(*) as total FROM tablas_premios";
$total_sorteos = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'];

$sql = "SELECT COUNT(DISTINCT cliente_id) as total FROM tablas_numeros";
$total_clientes = mysqli_fetch_assoc(mysqli_query($conn, $sql))['total'];

// ============================================
// REPORTE DE VENTAS POR RIFA
// ============================================
$sql = "SELECT tr.id, tr.nombre, tr.cantidad_numeros, tr.valor_numero, tr.estado,
               COUNT(tn.id) as vendidos,
               SUM(tr.valor_numero) as recaudado,
               (COUNT(tn.id) * 100.0 / tr.cantidad_numeros) as porcentaje
        FROM tablas_rifas tr
        LEFT JOIN tablas_numeros tn ON tr.id = tn.tabla_rifa_id
        WHERE 1=1";

if ($filtro_rifa) {
        if (is_array($filtro_rifa)) {
                $ids = array_map('intval', $filtro_rifa);
                if (count($ids) > 0) {
                        $sql .= " AND tr.id IN (" . implode(',', $ids) . ")";
                }
        } else {
                $sql .= " AND tr.id = " . intval($filtro_rifa);
        }
}

if ($filtro_fecha_desde) {
        $sql .= " AND tr.fecha_desde >= '" . mysqli_real_escape_string($conn, $filtro_fecha_desde) . "'";
}

if ($filtro_fecha_hasta) {
        $sql .= " AND tr.fecha_hasta <= '" . mysqli_real_escape_string($conn, $filtro_fecha_hasta) . "'";
}

$sql .= " GROUP BY tr.id ORDER BY tr.fecha_hasta DESC";
$reporte_ventas = mysqli_query($conn, $sql);

// Calcular total recaudado para la selección (si aplica)
$total_recaudado_seleccion = null;
$sql_total = "SELECT SUM(tr.valor_numero * (
                SELECT COUNT(*) FROM tablas_numeros tn WHERE tn.tabla_rifa_id = tr.id
        )) as total_sel FROM tablas_rifas tr WHERE 1=1";
if ($filtro_rifa) {
        if (is_array($filtro_rifa)) {
                $ids = array_map('intval', $filtro_rifa);
                if (count($ids) > 0) {
                        $sql_total .= " AND tr.id IN (" . implode(',', $ids) . ")";
                }
        } else {
                $sql_total .= " AND tr.id = " . intval($filtro_rifa);
        }
}
$res_total = mysqli_query($conn, $sql_total);
if ($res_total) {
        $row_total = mysqli_fetch_assoc($res_total);
        $total_recaudado_seleccion = $row_total['total_sel'] ?? 0;
}

// ============================================
// REPORTE DE GANADORES
// ============================================
$sql = "SELECT tp.*, tr.nombre as rifa, p.nombre as premio, p.valor as valor_premio,
               c.nombre as ganador, c.email, c.telefono
        FROM tablas_premios tp
        INNER JOIN tablas_rifas tr ON tp.tabla_rifa_id = tr.id
        INNER JOIN premios p ON tp.premio_id = p.id
        LEFT JOIN clientes c ON tp.cliente_id = c.id
        WHERE 1=1";

if ($filtro_rifa) {
        $sql .= " AND tr.id = " . intval($filtro_rifa);
}

$sql .= " ORDER BY tp.created_at DESC";
$reporte_ganadores = mysqli_query($conn, $sql);

// ============================================
// TOP CLIENTES
// ============================================
$sql = "SELECT u.nombre, u.email, u.telefono,
               COUNT(tn.id) as numeros_comprados,
               SUM(tr.valor_numero) as total_gastado
        FROM usuarios u
        INNER JOIN tablas_numeros tn ON u.id = tn.usuario_id
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
        GROUP BY u.id
        ORDER BY numeros_comprados DESC
        LIMIT 10";
$top_clientes = mysqli_query($conn, $sql);

// ============================================
// VENTAS POR DÍA (ÚLTIMOS 30 DÍAS)
// ============================================
$sql = "SELECT DATE(tn.fecha_compra) as fecha,
               COUNT(tn.id) as cantidad,
               SUM(tr.valor_numero) as total
        FROM tablas_numeros tn
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
        WHERE tn.fecha_compra >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(tn.fecha_compra)
        ORDER BY fecha DESC";
$ventas_por_dia = mysqli_query($conn, $sql);

// ============================================
// RIFAS MÁS VENDIDAS
// ============================================
$sql = "SELECT tr.nombre, tr.cantidad_numeros,
               COUNT(tn.id) as vendidos,
               (COUNT(tn.id) * 100.0 / tr.cantidad_numeros) as porcentaje
        FROM tablas_rifas tr
        LEFT JOIN tablas_numeros tn ON tr.id = tn.tabla_rifa_id
        GROUP BY tr.id
        ORDER BY vendidos DESC
        LIMIT 5";
$rifas_mas_vendidas = mysqli_query($conn, $sql);
?>

<div class="row">
        <div class="col-12">
                <h2 class="mb-4">
                        <i class="bi bi-graph-up"></i> Reportes y Estadísticas
                </h2>
        </div>
</div>

<!-- Estadísticas Generales -->
<div class="row mb-4">
        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-ticket-perforated fs-1 text-primary"></i>
                                <h3 class="mt-2"><?php echo $total_rifas; ?></h3>
                                <p class="text-muted mb-0">Total Rifas</p>
                        </div>
                </div>
        </div>

        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-check-circle fs-1 text-success"></i>
                                <h3 class="mt-2"><?php echo $rifas_activas; ?></h3>
                                <p class="text-muted mb-0">Rifas Activas</p>
                        </div>
                </div>
        </div>

        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-cart-check fs-1 text-info"></i>
                                <h3 class="mt-2"><?php echo $total_numeros_vendidos; ?></h3>
                                <p class="text-muted mb-0">Números Vendidos</p>
                        </div>
                </div>
        </div>

        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-cash-stack fs-1 text-warning"></i>
                                <h3 class="mt-2"><?php echo formatear_dinero($total_recaudado); ?></h3>
                                <p class="text-muted mb-0">Total Recaudado</p>
                        </div>
                </div>
        </div>

        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-trophy fs-1 text-danger"></i>
                                <h3 class="mt-2"><?php echo $total_sorteos; ?></h3>
                                <p class="text-muted mb-0">Sorteos Realizados</p>
                        </div>
                </div>
        </div>

        <div class="col-md-4 col-lg-2 mb-3">
                <div class="card text-center h-100">
                        <div class="card-body">
                                <i class="bi bi-people fs-1 text-secondary"></i>
                                <h3 class="mt-2"><?php echo $total_clientes; ?></h3>
                                <p class="text-muted mb-0">Clientes Únicos</p>
                        </div>
                </div>
        </div>
</div>

<!-- Filtros -->
<div class="row mb-4">
        <div class="col-12">
                <div class="card">
                        <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtros de Reportes</h5>
                        </div>
                        <div class="card-body">
                                <form method="GET" action="" class="row g-3">
                                        <div class="col-md-4">
                                                <label class="form-label">Rifa (puedes seleccionar varias)</label>
                                                <select class="form-select" name="rifa_id[]" multiple size="4">
                                                        <?php
                                                        mysqli_data_seek($rifas, 0);
                                                        while ($rifa = mysqli_fetch_assoc($rifas)):
                                                                $selected = '';
                                                                if ($filtro_rifa) {
                                                                        if (is_array($filtro_rifa) && in_array($rifa['id'], $filtro_rifa)) {
                                                                                $selected = 'selected';
                                                                        } elseif (!is_array($filtro_rifa) && $filtro_rifa == $rifa['id']) {
                                                                                $selected = 'selected';
                                                                        }
                                                                }
                                                        ?>
                                                                <option value="<?php echo $rifa['id']; ?>" <?php echo $selected; ?>>
                                                                        <?php echo $rifa['nombre']; ?>
                                                                </option>
                                                        <?php endwhile; ?>
                                                </select>
                                        </div>

                                        <div class="col-md-3">
                                                <label class="form-label">Fecha Desde</label>
                                                <input type="date" class="form-control" name="fecha_desde" value="<?php echo $filtro_fecha_desde; ?>">
                                        </div>

                                        <div class="col-md-3">
                                                <label class="form-label">Fecha Hasta</label>
                                                <input type="date" class="form-control" name="fecha_hasta" value="<?php echo $filtro_fecha_hasta; ?>">
                                        </div>

                                        <div class="col-md-2 d-flex align-items-end">
                                                <button type="submit" class="btn btn-primary w-100">
                                                        <i class="bi bi-search"></i> Filtrar
                                                </button>
                                        </div>

                                        <?php if ($filtro_rifa || $filtro_fecha_desde || $filtro_fecha_hasta): ?>
                                                <div class="col-12">
                                                        <a href="reportes.php" class="btn btn-secondary btn-sm">
                                                                <i class="bi bi-x-circle"></i> Limpiar Filtros
                                                        </a>
                                                </div>
                                        <?php endif; ?>
                                </form>
                        </div>
                </div>
        </div>
</div>

<!-- Mostrar mensajes de acción -->
<?php if ($mensaje_exito): ?>
        <div class="row mb-3">
                <div class="col-12">
                        <div class="alert alert-success"><?php echo $mensaje_exito; ?></div>
                </div>
        </div>
<?php endif; ?>
<?php if ($mensaje_error): ?>
        <div class="row mb-3">
                <div class="col-12">
                        <div class="alert alert-danger"><?php echo $mensaje_error; ?></div>
                </div>
        </div>
<?php endif; ?>

<!-- Reporte de Ventas por Rifa -->
<div class="row mb-4">
        <div class="col-12">
                <div class="card">
                        <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Reporte de Ventas por Rifa</h5>
                                <?php if (!is_null($total_recaudado_seleccion)): ?>
                                        <div class="text-white">
                                                <small>Valor total (selección): <strong><?php echo formatear_dinero($total_recaudado_seleccion); ?></strong></small>
                                        </div>
                                <?php endif; ?>
                                <button onclick="printElement('reporteVentas')" class="btn btn-sm btn-light">
                                        <i class="bi bi-printer"></i> Imprimir
                                </button>
                        </div>
                        <div class="card-body" id="reporteVentas">
                                <div class="table-responsive">
                                        <table class="table table-hover">
                                                <thead>
                                                        <tr>
                                                                <th>Rifa</th>
                                                                <th>Estado</th>
                                                                <th>Total Números</th>
                                                                <th>Vendidos</th>
                                                                <th>Disponibles</th>
                                                                <th>% Vendido</th>
                                                                <th>Valor Número</th>
                                                                <th>Recaudado</th>
                                                                <th>Acciones</th>
                                                        </tr>
                                                </thead>
                                                <tbody>
                                                        <?php if (mysqli_num_rows($reporte_ventas) > 0): ?>
                                                                <?php
                                                                $total_vendidos_general = 0;
                                                                $total_recaudado_general = 0;
                                                                while ($venta = mysqli_fetch_assoc($reporte_ventas)):
                                                                        $disponibles = $venta['cantidad_numeros'] - $venta['vendidos'];
                                                                        $total_vendidos_general += $venta['vendidos'];
                                                                        $total_recaudado_general += $venta['recaudado'];
                                                                ?>
                                                                        <tr>
                                                                                <td><strong><?php echo $venta['nombre']; ?></strong></td>
                                                                                <td>
                                                                                        <span class="badge bg-<?php echo $venta['estado'] == 'activa' ? 'success' : 'secondary'; ?>">
                                                                                                <?php echo ucfirst($venta['estado']); ?>
                                                                                        </span>
                                                                                </td>
                                                                                <td><?php echo $venta['cantidad_numeros']; ?></td>
                                                                                <td><strong><?php echo $venta['vendidos']; ?></strong></td>
                                                                                <td><?php echo $disponibles; ?></td>
                                                                                <td>
                                                                                        <div class="progress" style="height: 20px;">
                                                                                                <div class="progress-bar bg-info" style="width: <?php echo $venta['porcentaje']; ?>%">
                                                                                                        <?php echo number_format($venta['porcentaje'], 1); ?>%
                                                                                                </div>
                                                                                        </div>
                                                                                </td>
                                                                                <td><?php echo formatear_dinero($venta['valor_numero']); ?></td>
                                                                                <td><strong><?php echo formatear_dinero($venta['recaudado']); ?></strong></td>
                                                                                <td>
                                                                                        <form method="POST" action="" onsubmit="return confirm('¿Eliminar esta rifa y todos sus datos asociados? Esta acción no se puede deshacer.');">
                                                                                                <input type="hidden" name="rifa_id" value="<?php echo $venta['id']; ?>">
                                                                                                <button type="submit" name="eliminar_rifa" value="1" class="btn btn-sm btn-danger">
                                                                                                        <i class="bi bi-trash"></i> Eliminar
                                                                                                </button>
                                                                                        </form>
                                                                                </td>
                                                                        </tr>
                                                                <?php endwhile; ?>
                                                                <tr class="table-primary">
                                                                        <td colspan="3"><strong>TOTALES</strong></td>
                                                                        <td><strong><?php echo $total_vendidos_general; ?></strong></td>
                                                                        <td colspan="3"></td>
                                                                        <td><strong><?php echo formatear_dinero($total_recaudado_general); ?></strong></td>
                                                                </tr>
                                                        <?php else: ?>
                                                                <tr>
                                                                        <td colspan="8" class="text-center">
                                                                                <div class="alert alert-info mb-0">
                                                                                        <i class="bi bi-info-circle"></i> No hay datos para mostrar
                                                                                </div>
                                                                        </td>
                                                                </tr>
                                                        <?php endif; ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                </div>
        </div>
</div>

<!-- Reporte de Ganadores -->
<div class="row mb-4">
        <div class="col-12">
                <div class="card">
                        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="bi bi-trophy-fill"></i> Reporte de Ganadores</h5>
                                <button onclick="printElement('reporteGanadores')" class="btn btn-sm btn-dark">
                                        <i class="bi bi-printer"></i> Imprimir
                                </button>
                        </div>
                        <div class="card-body" id="reporteGanadores">
                                <div class="table-responsive">
                                        <table class="table table-hover">
                                                <thead>
                                                        <tr>
                                                                <th>Rifa</th>
                                                                <th>Premio</th>
                                                                <th>Valor</th>
                                                                <th>Número Ganador</th>
                                                                <th>Ganador</th>
                                                                <th>Contacto</th>
                                                                <th>Fecha Sorteo</th>
                                                        </tr>
                                                </thead>
                                                <tbody>
                                                        <?php if (mysqli_num_rows($reporte_ganadores) > 0): ?>
                                                                <?php
                                                                $total_premios_entregados = 0;
                                                                while ($ganador = mysqli_fetch_assoc($reporte_ganadores)):
                                                                        $total_premios_entregados += $ganador['valor_premio'];
                                                                ?>
                                                                        <tr>
                                                                                <td><strong><?php echo $ganador['rifa']; ?></strong></td>
                                                                                <td><?php echo $ganador['premio']; ?></td>
                                                                                <td><?php echo formatear_dinero($ganador['valor_premio']); ?></td>
                                                                                <td>
                                                                                        <span class="badge bg-success fs-6">
                                                                                                <?php echo str_pad($ganador['numero_ganador'], 2, '0', STR_PAD_LEFT); ?>
                                                                                        </span>
                                                                                </td>
                                                                                <td><strong><?php echo $ganador['ganador']; ?></strong></td>
                                                                                <td>
                                                                                        <small>
                                                                                                <?php if ($ganador['email']): ?>
                                                                                                        <i class="bi bi-envelope"></i> <?php echo $ganador['email']; ?><br>
                                                                                                <?php endif; ?>
                                                                                                <?php if ($ganador['telefono']): ?>
                                                                                                        <i class="bi bi-telephone"></i> <?php echo $ganador['telefono']; ?>
                                                                                                <?php endif; ?>
                                                                                        </small>
                                                                                </td>
                                                                                <td><small><?php echo formatear_fecha_hora($ganador['created_at']); ?></small></td>
                                                                        </tr>
                                                                <?php endwhile; ?>
                                                                <tr class="table-warning">
                                                                        <td colspan="2"><strong>TOTAL PREMIOS ENTREGADOS</strong></td>
                                                                        <td colspan="5"><strong><?php echo formatear_dinero($total_premios_entregados); ?></strong></td>
                                                                </tr>
                                                        <?php else: ?>
                                                                <tr>
                                                                        <td colspan="7" class="text-center">
                                                                                <div class="alert alert-info mb-0">
                                                                                        <i class="bi bi-info-circle"></i> No hay ganadores registrados
                                                                                </div>
                                                                        </td>
                                                                </tr>
                                                        <?php endif; ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                </div>
        </div>
</div>

<!-- Top Clientes y Rifas Más Vendidas -->
<div class="row mb-4">
        <!-- Top 10 Clientes -->
        <div class="col-md-6 mb-3">
                <div class="card h-100">
                        <div class="card-header bg-info text-white">
                                <h5 class="mb-0"><i class="bi bi-star-fill"></i> Top 10 Clientes</h5>
                        </div>
                        <div class="card-body">
                                <div class="table-responsive">
                                        <table class="table table-sm">
                                                <thead>
                                                        <tr>
                                                                <th>#</th>
                                                                <th>Cliente</th>
                                                                <th>Números</th>
                                                                <th>Total Gastado</th>
                                                        </tr>
                                                </thead>
                                                <tbody>
                                                        <?php if (mysqli_num_rows($top_clientes) > 0): ?>
                                                                <?php
                                                                $posicion = 1;
                                                                while ($cliente = mysqli_fetch_assoc($top_clientes)):
                                                                ?>
                                                                        <tr>
                                                                                <td>
                                                                                        <?php if ($posicion <= 3): ?>
                                                                                                <span class="badge bg-warning"><?php echo $posicion; ?></span>
                                                                                        <?php else: ?>
                                                                                                <?php echo $posicion; ?>
                                                                                        <?php endif; ?>
                                                                                </td>
                                                                                <td>
                                                                                        <strong><?php echo $cliente['nombre']; ?></strong><br>
                                                                                        <small class="text-muted">
                                                                                                <?php if ($cliente['email']): ?>
                                                                                                        <?php echo $cliente['email']; ?>
                                                                                                <?php endif; ?>
                                                                                        </small>
                                                                                </td>
                                                                                <td><strong><?php echo $cliente['numeros_comprados']; ?></strong></td>
                                                                                <td><?php echo formatear_dinero($cliente['total_gastado']); ?></td>
                                                                        </tr>
                                                                <?php
                                                                        $posicion++;
                                                                endwhile;
                                                                ?>
                                                        <?php else: ?>
                                                                <tr>
                                                                        <td colspan="4" class="text-center">
                                                                                <small class="text-muted">No hay datos</small>
                                                                        </td>
                                                                </tr>
                                                        <?php endif; ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                </div>
        </div>

        <!-- Rifas Más Vendidas -->
        <div class="col-md-6 mb-3">
                <div class="card h-100">
                        <div class="card-header bg-danger text-white">
                                <h5 class="mb-0"><i class="bi bi-fire"></i> Top 5 Rifas Más Vendidas</h5>
                        </div>
                        <div class="card-body">
                                <div class="table-responsive">
                                        <table class="table table-sm">
                                                <thead>
                                                        <tr>
                                                                <th>#</th>
                                                                <th>Rifa</th>
                                                                <th>Vendidos</th>
                                                                <th>% Vendido</th>
                                                        </tr>
                                                </thead>
                                                <tbody>
                                                        <?php if (mysqli_num_rows($rifas_mas_vendidas) > 0): ?>
                                                                <?php
                                                                $posicion = 1;
                                                                while ($rifa = mysqli_fetch_assoc($rifas_mas_vendidas)):
                                                                ?>
                                                                        <tr>
                                                                                <td>
                                                                                        <?php if ($posicion <= 3): ?>
                                                                                                <span class="badge bg-warning"><?php echo $posicion; ?></span>
                                                                                        <?php else: ?>
                                                                                                <?php echo $posicion; ?>
                                                                                        <?php endif; ?>
                                                                                </td>
                                                                                <td><strong><?php echo $rifa['nombre']; ?></strong></td>
                                                                                <td>
                                                                                        <strong><?php echo $rifa['vendidos']; ?></strong> / <?php echo $rifa['cantidad_numeros']; ?>
                                                                                </td>
                                                                                <td>
                                                                                        <div class="progress" style="height: 20px;">
                                                                                                <div class="progress-bar bg-success" style="width: <?php echo $rifa['porcentaje']; ?>%">
                                                                                                        <?php echo number_format($rifa['porcentaje'], 1); ?>%
                                                                                                </div>
                                                                                        </div>
                                                                                </td>
                                                                        </tr>
                                                                <?php
                                                                        $posicion++;
                                                                endwhile;
                                                                ?>
                                                        <?php else: ?>
                                                                <tr>
                                                                        <td colspan="4" class="text-center">
                                                                                <small class="text-muted">No hay datos</small>
                                                                        </td>
                                                                </tr>
                                                        <?php endif; ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                </div>
        </div>
</div>

<!-- Ventas por Día (Últimos 30 días) -->
<div class="row mb-4">
        <div class="col-12">
                <div class="card">
                        <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bi bi-calendar3"></i> Ventas por Día (Últimos 30 días)</h5>
                        </div>
                        <div class="card-body">
                                <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                                <thead>
                                                        <tr>
                                                                <th>Fecha</th>
                                                                <th>Cantidad de Números</th>
                                                                <th>Total Vendido</th>
                                                                <th>Gráfico</th>
                                                        </tr>
                                                </thead>
                                                <tbody>
                                                        <?php if (mysqli_num_rows($ventas_por_dia) > 0): ?>
                                                                <?php
                                                                // Calcular el máximo para la barra de progreso
                                                                $max_cantidad = 0;
                                                                $ventas_array = [];
                                                                while ($venta = mysqli_fetch_assoc($ventas_por_dia)) {
                                                                        $ventas_array[] = $venta;
                                                                        if ($venta['cantidad'] > $max_cantidad) {
                                                                                $max_cantidad = $venta['cantidad'];
                                                                        }
                                                                }

                                                                foreach ($ventas_array as $venta):
                                                                        $porcentaje_barra = $max_cantidad > 0 ? ($venta['cantidad'] / $max_cantidad) * 100 : 0;
                                                                ?>
                                                                        <tr>
                                                                                <td><strong><?php echo formatear_fecha($venta['fecha']); ?></strong></td>
                                                                                <td><?php echo $venta['cantidad']; ?> números</td>
                                                                                <td><?php echo formatear_dinero($venta['total']); ?></td>
                                                                                <td>
                                                                                        <div class="progress" style="height: 20px; min-width: 200px;">
                                                                                                <div class="progress-bar bg-primary" style="width: <?php echo $porcentaje_barra; ?>%">
                                                                                                        <?php echo $venta['cantidad']; ?>
                                                                                                </div>
                                                                                        </div>
                                                                                </td>
                                                                        </tr>
                                                                <?php endforeach; ?>
                                                        <?php else: ?>
                                                                <tr>
                                                                        <td colspan="4" class="text-center">
                                                                                <div class="alert alert-info mb-0">
                                                                                        <i class="bi bi-info-circle"></i> No hay ventas en los últimos 30 días
                                                                                </div>
                                                                        </td>
                                                                </tr>
                                                        <?php endif; ?>
                                                </tbody>
                                        </table>
                                </div>
                        </div>
                </div>
        </div>
</div>

<!-- Resumen Final -->
<div class="row mb-4">
        <div class="col-12">
                <div class="card border-primary">
                        <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Resumen General del Sistema</h5>
                        </div>
                        <div class="card-body">
                                <div class="row">
                                        <div class="col-md-3 mb-3">
                                                <div class="text-center p-3 bg-light rounded">
                                                        <i class="bi bi-ticket-perforated fs-1 text-primary"></i>
                                                        <h4 class="mt-2"><?php echo $total_rifas; ?></h4>
                                                        <p class="text-muted mb-0">Rifas Creadas</p>
                                                        <small class="text-success"><?php echo $rifas_activas; ?> activas</small>
                                                </div>
                                        </div>

                                        <div class="col-md-3 mb-3">
                                                <div class="text-center p-3 bg-light rounded">
                                                        <i class="bi bi-cart-check fs-1 text-info"></i>
                                                        <h4 class="mt-2"><?php echo $total_numeros_vendidos; ?></h4>
                                                        <p class="text-muted mb-0">Números Vendidos</p>
                                                        <small class="text-muted">En todas las rifas</small>
                                                </div>
                                        </div>

                                        <div class="col-md-3 mb-3">
                                                <div class="text-center p-3 bg-light rounded">
                                                        <i class="bi bi-cash-stack fs-1 text-warning"></i>
                                                        <h4 class="mt-2"><?php echo formatear_dinero($total_recaudado); ?></h4>
                                                        <p class="text-muted mb-0">Total Recaudado</p>
                                                        <small class="text-muted">Ingresos totales</small>
                                                </div>
                                        </div>

                                        <div class="col-md-3 mb-3">
                                                <div class="text-center p-3 bg-light rounded">
                                                        <i class="bi bi-trophy fs-1 text-danger"></i>
                                                        <h4 class="mt-2"><?php echo $total_sorteos; ?></h4>
                                                        <p class="text-muted mb-0">Sorteos Realizados</p>
                                                        <small class="text-muted">Premios entregados</small>
                                                </div>
                                        </div>
                                </div>

                                <hr>

                                <div class="row">
                                        <div class="col-md-6">
                                                <h6><i class="bi bi-info-circle"></i> Información Adicional:</h6>
                                                <ul class="list-unstyled">
                                                        <li><i class="bi bi-check-circle text-success"></i> Total de clientes únicos: <strong><?php echo $total_clientes; ?></strong></li>
                                                        <li><i class="bi bi-check-circle text-success"></i> Sistema operativo desde: <strong><?php echo date('Y'); ?></strong></li>
                                                        <li><i class="bi bi-check-circle text-success"></i> Última actualización: <strong><?php echo formatear_fecha_hora(date('Y-m-d H:i:s')); ?></strong></li>
                                                </ul>
                                        </div>

                                        <div class="col-md-6">
                                                <h6><i class="bi bi-graph-up"></i> Rendimiento:</h6>
                                                <ul class="list-unstyled">
                                                        <?php
                                                        $promedio_venta = $total_rifas > 0 ? $total_numeros_vendidos / $total_rifas : 0;
                                                        $promedio_recaudado = $total_rifas > 0 ? $total_recaudado / $total_rifas : 0;
                                                        ?>
                                                        <li><i class="bi bi-arrow-right text-primary"></i> Promedio de números por rifa: <strong><?php echo number_format($promedio_venta, 2); ?></strong></li>
                                                        <li><i class="bi bi-arrow-right text-primary"></i> Promedio recaudado por rifa: <strong><?php echo formatear_dinero($promedio_recaudado); ?></strong></li>
                                                        <li><i class="bi bi-arrow-right text-primary"></i> Tasa de sorteos: <strong><?php echo $total_rifas > 0 ? number_format(($total_sorteos / $total_rifas) * 100, 1) : 0; ?>%</strong></li>
                                                </ul>
                                        </div>
                                </div>
                        </div>
                </div>
        </div>
</div>

<?php
cerrar_db($conn);
include('../../includes/footer.php');
?>