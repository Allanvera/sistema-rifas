<?php

/**
 * SISTEMA DE SORTEOS
 * PHP PROCEDURAL
 */
$page_title = 'Sorteos';
include('../../includes/header.php');

// Verificar que sea administrador
requerir_rol('Administrador');

// Conectar a la base de datos
$conn = conectar_db();

$mensaje = '';
$tipo_mensaje = '';

// ============================================
// REALIZAR SORTEO (aleatorio o manual)
// ============================================
if (isset($_POST['realizar_sorteo'])) {
    $rifa_id = intval($_POST['rifa_id']);
    $premio_id = intval($_POST['premio_id']);
    $modo = isset($_POST['modo']) && $_POST['modo'] === 'manual' ? 'manual' : 'aleatorio';

    // Iniciar transacción
    mysqli_begin_transaction($conn);

    try {
        // Verificar que la rifa tenga números vendidos
        $sql = "SELECT COUNT(*) as total FROM tablas_numeros WHERE tabla_rifa_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $total_vendidos = mysqli_fetch_assoc($result)['total'];
        mysqli_stmt_close($stmt);

        if ($total_vendidos == 0) {
            throw new Exception('La rifa no tiene números vendidos');
        }

        // Verificar que el premio no esté ya asignado a esta rifa
        $sql = "SELECT id FROM tablas_premios WHERE tabla_rifa_id = ? AND premio_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $rifa_id, $premio_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {
            throw new Exception('Este premio ya fue asignado en esta rifa');
        }
        mysqli_stmt_close($stmt);

        // Seleccionar ganador según modo
        if ($modo === 'manual') {
            $numero_ganador = intval($_POST['numero_ganador'] ?? 0);
            if ($numero_ganador <= 0) {
                throw new Exception('Número ganador inválido');
            }

            // Verificar que el número esté vendido en esta rifa
            $sql = "SELECT id, numero, cliente_id FROM tablas_numeros WHERE tabla_rifa_id = ? AND numero = ? LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ii", $rifa_id, $numero_ganador);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $ganador = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$ganador) {
                throw new Exception('El número indicado no está vendido en esta rifa');
            }
        } else {
            // Aleatorio: Obtener un número ganador aleatorio de los vendidos
            $sql = "SELECT id, numero, cliente_id
                    FROM tablas_numeros
                    WHERE tabla_rifa_id = ?
                    ORDER BY RAND()
                    LIMIT 1";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $rifa_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $ganador = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if (!$ganador) {
                throw new Exception('No se pudo seleccionar un ganador');
            }
        }

        // Insertar el premio asignado
        $sql = "INSERT INTO tablas_premios (tabla_rifa_id, premio_id, numero_ganador, cliente_id)
                VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "iiii", $rifa_id, $premio_id, $ganador['numero'], $ganador['cliente_id']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Confirmar transacción
        mysqli_commit($conn);

        establecer_mensaje('success', "¡Sorteo realizado! Número ganador: " . str_pad($ganador['numero'], 2, '0', STR_PAD_LEFT));
        redirigir('pages/admin/sorteos.php');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $mensaje = 'Error al realizar el sorteo: ' . $e->getMessage();
        $tipo_mensaje = 'danger';
    }
}

// ============================================
// ELIMINAR SORTEO
// ============================================
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    $sql = "DELETE FROM tablas_premios WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Sorteo eliminado correctamente');
    } else {
        establecer_mensaje('error', 'Error al eliminar el sorteo');
    }
    mysqli_stmt_close($stmt);
    redirigir('pages/admin/sorteos.php');
}

// ============================================
// OBTENER RIFAS ACTIVAS Y FINALIZADAS
// ============================================
$sql = "SELECT * FROM tablas_rifas WHERE estado IN ('activa', 'finalizada') ORDER BY fecha_hasta DESC";
$rifas = mysqli_query($conn, $sql);

// ============================================
// OBTENER PREMIOS DISPONIBLES
// ============================================
$sql = "SELECT * FROM premios ORDER BY nombre";
$premios = mysqli_query($conn, $sql);

// ============================================
// OBTENER HISTORIAL DE SORTEOS
// ============================================
$sql = "SELECT tp.*, tr.nombre as rifa, p.nombre as premio, p.valor as valor_premio,
               tp.numero_ganador, c.nombre as ganador
        FROM tablas_premios tp
        INNER JOIN tablas_rifas tr ON tp.tabla_rifa_id = tr.id
        INNER JOIN premios p ON tp.premio_id = p.id
        LEFT JOIN clientes c ON tp.cliente_id = c.id
        ORDER BY tp.created_at DESC";
$historial_sorteos = mysqli_query($conn, $sql);

// ============================================
// OBTENER RIFA SELECCIONADA
// ============================================
$rifa_seleccionada = null;
$numeros_vendidos = [];
$premios_asignados = [];

if (isset($_GET['rifa_id'])) {
    $rifa_id = $_GET['rifa_id'];

    // Obtener datos de la rifa
    $sql = "SELECT * FROM tablas_rifas WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $rifa_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rifa_seleccionada = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($rifa_seleccionada) {
        // Obtener números vendidos
        $sql = "SELECT tn.numero, c.nombre as cliente
                FROM tablas_numeros tn
                INNER JOIN clientes c ON tn.cliente_id = c.id
                WHERE tn.tabla_rifa_id = ?
                ORDER BY tn.numero";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $numeros_vendidos[] = $row;
        }
        mysqli_stmt_close($stmt);

        // Obtener premios ya asignados
        $sql = "SELECT tp.*, p.nombre as premio, p.valor
                FROM tablas_premios tp
                INNER JOIN premios p ON tp.premio_id = p.id
                WHERE tp.tabla_rifa_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $premios_asignados[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-trophy"></i> Sistema de Sorteos
        </h2>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Selección de Rifa -->
    <div class="col-md-12 mb-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-ticket"></i> Seleccionar Rifa para Sorteo</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($rifas) > 0): ?>
                    <div class="row">
                        <?php
                        mysqli_data_seek($rifas, 0);
                        while ($rifa = mysqli_fetch_assoc($rifas)):
                            // Contar números vendidos
                            $sql = "SELECT COUNT(*) as vendidos FROM tablas_numeros WHERE tabla_rifa_id = " . $rifa['id'];
                            $result = mysqli_query($conn, $sql);
                            $vendidos = mysqli_fetch_assoc($result)['vendidos'];

                            // Contar premios asignados
                            $sql = "SELECT COUNT(*) as asignados FROM tablas_premios WHERE tabla_rifa_id = " . $rifa['id'];
                            $result = mysqli_query($conn, $sql);
                            $asignados = mysqli_fetch_assoc($result)['asignados'];

                            $porcentaje = ($vendidos / $rifa['cantidad_numeros']) * 100;
                        ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100 <?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'border-primary' : ''; ?>">
                                    <div class="card-body">
                                        <h5 class="card-title">
                                            <?php echo $rifa['nombre']; ?>
                                            <span class="badge bg-<?php echo $rifa['estado'] == 'activa' ? 'success' : 'secondary'; ?>">
                                                <?php echo ucfirst($rifa['estado']); ?>
                                            </span>
                                        </h5>
                                        <p class="card-text">
                                            <small class="text-muted"><?php echo substr($rifa['descripcion'], 0, 80); ?></small>
                                        </p>
                                        <ul class="list-unstyled">
                                            <li><i class="bi bi-calendar"></i> Hasta: <?php echo formatear_fecha($rifa['fecha_hasta']); ?></li>
                                            <li><i class="bi bi-check-circle"></i> Vendidos: <strong><?php echo $vendidos; ?></strong> / <?php echo $rifa['cantidad_numeros']; ?></li>
                                            <li><i class="bi bi-trophy"></i> Premios asignados: <strong><?php echo $asignados; ?></strong></li>
                                        </ul>
                                        <div class="progress mb-3" style="height: 20px;">
                                            <div class="progress-bar bg-success" style="width: <?php echo $porcentaje; ?>%">
                                                <?php echo number_format($porcentaje, 1); ?>%
                                            </div>
                                        </div>
                                        <?php if ($vendidos > 0): ?>
                                            <a href="sorteos.php?rifa_id=<?php echo $rifa['id']; ?>"
                                                class="btn btn-<?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'success' : 'primary'; ?> w-100">
                                                <i class="bi bi-<?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'check-circle' : 'arrow-right'; ?>"></i>
                                                <?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'Seleccionada' : 'Seleccionar'; ?>
                                            </a>
                                        <?php else: ?>
                                            <button class="btn btn-secondary w-100" disabled>
                                                <i class="bi bi-x-circle"></i> Sin números vendidos
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle"></i> No hay rifas disponibles para sorteo
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($rifa_seleccionada): ?>
    <div class="row">
        <!-- Formulario de Sorteo -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-dice-5"></i> Realizar Sorteo - <?php echo $rifa_seleccionada['nombre']; ?></h5>
                </div>
                <div class="card-body">
                    <?php if (count($numeros_vendidos) > 0): ?>
                        <form method="POST" action="" id="formSorteo">
                            <input type="hidden" name="rifa_id" value="<?php echo $rifa_seleccionada['id']; ?>">

                            <div class="mb-3">
                                <label class="form-label">Modo de Sorteo *</label>
                                <div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="modo" id="modo_aleatorio" value="aleatorio" checked>
                                        <label class="form-check-label" for="modo_aleatorio">Aleatorio</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="modo" id="modo_manual" value="manual">
                                        <label class="form-check-label" for="modo_manual">Manual (ingresar número ganador)</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3" id="campoNumeroManual" style="display:none;">
                                <label class="form-label">Número Ganador (manual)</label>
                                <input type="number" min="1" class="form-control" name="numero_ganador" id="numero_ganador" placeholder="Ingrese el número ganador">
                                <div class="form-text">Ingrese un número vendido para esta rifa.</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Premio a Sortear *</label>
                                <select class="form-select" name="premio_id" required>
                                    <option value="">Seleccione un premio</option>
                                    <?php
                                    mysqli_data_seek($premios, 0);
                                    while ($premio = mysqli_fetch_assoc($premios)):
                                        // Verificar si ya fue asignado
                                        $ya_asignado = false;
                                        foreach ($premios_asignados as $pa) {
                                            if ($pa['premio_id'] == $premio['id']) {
                                                $ya_asignado = true;
                                                break;
                                            }
                                        }
                                    ?>
                                        <option value="<?php echo $premio['id']; ?>" <?php echo $ya_asignado ? 'disabled' : ''; ?>>
                                            <?php echo $premio['nombre']; ?> - <?php echo formatear_dinero($premio['valor']); ?>
                                            <?php echo $ya_asignado ? '(Ya asignado)' : ''; ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>Información del sorteo:</strong><br>
                                • Total de números vendidos: <strong><?php echo count($numeros_vendidos); ?></strong><br>
                                • El ganador será seleccionado aleatoriamente<br>
                                • Esta acción no se puede deshacer fácilmente
                            </div>

                            <div class="d-grid">
                                <button type="submit" name="realizar_sorteo" class="btn btn-success btn-lg"
                                    onclick="return confirm('¿Está seguro de realizar el sorteo? El ganador será seleccionado aleatoriamente.')">
                                    <i class="bi bi-dice-5"></i> Realizar Sorteo Aleatorio
                                </button>
                            </div>
                        </form>
                        <script>
                            (function(){
                                const modoAle = document.getElementById('modo_aleatorio');
                                const modoMan = document.getElementById('modo_manual');
                                const campo = document.getElementById('campoNumeroManual');
                                const inputNumero = document.getElementById('numero_ganador');

                                function actualizar() {
                                    if (modoMan.checked) {
                                        campo.style.display = 'block';
                                        inputNumero.required = true;
                                    } else {
                                        campo.style.display = 'none';
                                        inputNumero.required = false;
                                        inputNumero.value = '';
                                    }
                                }

                                modoAle.addEventListener('change', actualizar);
                                modoMan.addEventListener('change', actualizar);
                                actualizar();
                            })();
                        </script>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            <i class="bi bi-exclamation-triangle"></i> Esta rifa no tiene números vendidos
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Números Vendidos -->
            <div class="card mt-3">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-list-ol"></i> Números Vendidos (<?php echo count($numeros_vendidos); ?>)</h5>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if (count($numeros_vendidos) > 0): ?>
                        <div class="row g-2">
                            <?php foreach ($numeros_vendidos as $num): ?>
                                <div class="col-3 col-md-2">
                                    <div class="badge bg-primary w-100 p-2" title="<?php echo $num['cliente']; ?>">
                                        <?php echo str_pad($num['numero'], 2, '0', STR_PAD_LEFT); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> No hay números vendidos
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Premios Asignados en esta Rifa -->
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0"><i class="bi bi-trophy-fill"></i> Premios Asignados en esta Rifa</h5>
                </div>
                <div class="card-body">
                    <?php if (count($premios_asignados) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Premio</th>
                                        <th>Número</th>
                                        <th>Fecha</th>
                                        <th>Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($premios_asignados as $pa): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $pa['premio']; ?></strong><br>
                                                <small class="text-muted"><?php echo formatear_dinero($pa['valor']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-success fs-5">
                                                    <?php echo str_pad($pa['numero_ganador'], 2, '0', STR_PAD_LEFT); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo formatear_fecha_hora($pa['created_at']); ?></small>
                                            </td>
                                            <td>
                                                <a href="sorteos.php?eliminar=<?php echo $pa['id']; ?>&rifa_id=<?php echo $rifa_seleccionada['id'];
                                                                                                                ?>
                                                    class=" btn btn-sm btn-danger delete-confirm"
                                                    title="Eliminar sorteo">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> No se han asignado premios en esta rifa aún
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Historial de Todos los Sorteos -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historial de Sorteos</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($historial_sorteos) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Rifa</th>
                                    <th>Premio</th>
                                    <th>Número Ganador</th>
                                    <th>Ganador</th>
                                    <th>Fecha del Sorteo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                mysqli_data_seek($historial_sorteos, 0);
                                while ($sorteo = mysqli_fetch_assoc($historial_sorteos)):
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $sorteo['rifa']; ?></strong>
                                        </td>
                                        <td>
                                            <strong><?php echo $sorteo['premio']; ?></strong><br>
                                            <small class="text-muted"><?php echo formatear_dinero($sorteo['valor_premio']); ?></small>
                                        </td>
                                        <td>
                                            <span class="badge bg-success fs-5">
                                                <?php echo str_pad($sorteo['numero_ganador'], 2, '0', STR_PAD_LEFT); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <i class="bi bi-person-fill"></i> <?php echo $sorteo['ganador']; ?>
                                        </td>
                                        <td>
                                            <small><?php echo formatear_fecha_hora($sorteo['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <a href="sorteos.php?eliminar=<?php echo $sorteo['id']; ?>"
                                                class="btn btn-sm btn-danger delete-confirm"
                                                title="Eliminar sorteo">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No hay sorteos realizados aún
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php
cerrar_db($conn);
include('../../includes/footer.php');
?>