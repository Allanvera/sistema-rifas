<?php

/**
 * DASHBOARD PRINCIPAL
 * PHP PROCEDURAL - Usando funciones
 */
$page_title = 'Dashboard';
include('includes/header.php');

// Conectar a la base de datos
$conn = conectar_db();

// ============================================
// OBTENER ESTADÍSTICAS
// ============================================

// Total de rifas
$sql = "SELECT COUNT(*) as total FROM tablas_rifas";
$result = mysqli_query($conn, $sql);
$total_rifas = mysqli_fetch_assoc($result)['total'];

// Rifas activas
$sql = "SELECT COUNT(*) as total FROM tablas_rifas WHERE estado = 'activa'";
$result = mysqli_query($conn, $sql);
$rifas_activas = mysqli_fetch_assoc($result)['total'];

// Total de números vendidos
$sql = "SELECT COUNT(*) as total FROM tablas_numeros";
$result = mysqli_query($conn, $sql);
$numeros_vendidos = mysqli_fetch_assoc($result)['total'];

// Total recaudado
$sql = "SELECT SUM(tr.valor_numero) as total
        FROM tablas_numeros tn
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id";
$result = mysqli_query($conn, $sql);
$total_recaudado = mysqli_fetch_assoc($result)['total'] ?? 0;

// ============================================
// RIFAS ACTIVAS CON DETALLES
// ============================================
$sql = "SELECT tr.*,
        (SELECT COUNT(*) FROM tablas_numeros WHERE tabla_rifa_id = tr.id) as vendidos
        FROM tablas_rifas tr
        WHERE tr.estado = 'activa'
        ORDER BY tr.fecha_hasta ASC
        LIMIT 5";
$rifas_activas_list = mysqli_query($conn, $sql);

// ============================================
// ÚLTIMAS VENTAS
// ============================================
$sql = "SELECT tn.*, tr.nombre as rifa, u.nombre as cliente
        FROM tablas_numeros tn
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
        INNER JOIN usuarios u ON tn.usuario_id = u.id
        ORDER BY tn.fecha_compra DESC
        LIMIT 10";
$ultimas_ventas = mysqli_query($conn, $sql);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-speedometer2"></i> Dashboard
        </h2>
    </div>
</div>

<!-- Tarjetas de Estadísticas -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Rifas</h6>
                        <h2 class="mb-0"><?php echo $total_rifas; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-ticket-perforated" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Rifas Activas</h6>
                        <h2 class="mb-0"><?php echo $rifas_activas; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-check-circle" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Números Vendidos</h6>
                        <h2 class="mb-0"><?php echo $numeros_vendidos; ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-cart-check" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-warning text-dark">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title mb-0">Total Recaudado</h6>
                        <h2 class="mb-0"><?php echo formatear_dinero($total_recaudado); ?></h2>
                    </div>
                    <div>
                        <i class="bi bi-cash-stack" style="font-size: 3rem; opacity: 0.5;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rifas Activas -->
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-ticket"></i> Rifas Activas</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($rifas_activas_list) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Fecha Hasta</th>
                                    <th>Valor</th>
                                    <th>Vendidos</th>
                                    <th>Progreso</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($rifa = mysqli_fetch_assoc($rifas_activas_list)):
                                    $porcentaje = ($rifa['vendidos'] / $rifa['cantidad_numeros']) * 100;
                                ?>
                                    <tr>
                                        <td><strong><?php echo $rifa['nombre']; ?></strong></td>
                                        <td><?php echo formatear_fecha($rifa['fecha_hasta']); ?></td>
                                        <td><?php echo formatear_dinero($rifa['valor_numero']); ?></td>
                                        <td><?php echo $rifa['vendidos']; ?> / <?php echo $rifa['cantidad_numeros']; ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?php echo $porcentaje >= 80 ? 'bg-success' : ($porcentaje >= 50 ? 'bg-warning' : 'bg-info'); ?>"
                                                    role="progressbar"
                                                    style="width: <?php echo $porcentaje; ?>%">
                                                    <?php echo number_format($porcentaje, 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No hay rifas activas en este momento.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Últimas Ventas -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Últimas Ventas</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (mysqli_num_rows($ultimas_ventas) > 0): ?>
                    <ul class="list-group list-group-flush">
                        <?php while ($venta = mysqli_fetch_assoc($ultimas_ventas)): ?>
                            <li class="list-group-item px-0">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <strong><?php echo $venta['rifa']; ?></strong><br>
                                        <small class="text-muted">
                                            <i class="bi bi-person"></i> <?php echo $venta['cliente']; ?><br>
                                            <i class="bi bi-hash"></i> Número: <?php echo $venta['numero']; ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted">
                                            <?php echo formatear_fecha_hora($venta['fecha_compra'], 'd/m H:i'); ?>
                                        </small>
                                    </div>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No hay ventas registradas.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
// Cerrar conexión
cerrar_db($conn);

include('includes/footer.php');
?>