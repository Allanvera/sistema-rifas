<?php

/**
 * GESTIÓN DE RIFAS - CRUD
 * PHP PROCEDURAL
 */
$page_title = 'Gestión de Rifas';
include('../../includes/header.php');

// Verificar que sea administrador
requerir_rol('Administrador');

// Conectar a la base de datos
$conn = conectar_db();

$mensaje = '';
$tipo_mensaje = '';

// ============================================
// PROCESAR ACCIONES
// ============================================

// CREAR NUEVA RIFA
if (isset($_POST['crear'])) {
    $nombre = limpiar($_POST['nombre']);
    $descripcion = limpiar($_POST['descripcion']);
    $fecha_desde = $_POST['fecha_desde'];
    $fecha_hasta = $_POST['fecha_hasta'];
    $valor_numero = $_POST['valor_numero'];
    $cantidad_numeros = $_POST['cantidad_numeros'];

    $sql = "INSERT INTO tablas_rifas (nombre, descripcion, fecha_desde, fecha_hasta, valor_numero, cantidad_numeros, estado) 
            VALUES (?, ?, ?, ?, ?, ?, 'activa')";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssdi", $nombre, $descripcion, $fecha_desde, $fecha_hasta, $valor_numero, $cantidad_numeros);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Rifa creada exitosamente');
        redirigir('pages/admin/rifas.php');
    } else {
        $mensaje = 'Error al crear la rifa';
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ACTUALIZAR RIFA
if (isset($_POST['actualizar'])) {
    $id = $_POST['id'];
    $nombre = limpiar($_POST['nombre']);
    $descripcion = limpiar($_POST['descripcion']);
    $fecha_desde = $_POST['fecha_desde'];
    $fecha_hasta = $_POST['fecha_hasta'];
    $valor_numero = $_POST['valor_numero'];
    $cantidad_numeros = $_POST['cantidad_numeros'];
    $estado = $_POST['estado'];

    $sql = "UPDATE tablas_rifas 
            SET nombre = ?, descripcion = ?, fecha_desde = ?, fecha_hasta = ?, 
                valor_numero = ?, cantidad_numeros = ?, estado = ?
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssdisi", $nombre, $descripcion, $fecha_desde, $fecha_hasta, $valor_numero, $cantidad_numeros, $estado, $id);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Rifa actualizada exitosamente');
        redirigir('pages/admin/rifas.php');
    } else {
        $mensaje = 'Error al actualizar la rifa';
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ELIMINAR RIFA
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    // Verificar si tiene números vendidos
    $sql = "SELECT COUNT(*) as total FROM tablas_numeros WHERE tabla_rifa_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row['total'] > 0) {
        establecer_mensaje('warning', 'No se puede eliminar una rifa con números vendidos');
        redirigir('pages/admin/rifas.php');
    } else {
        $sql = "DELETE FROM tablas_rifas WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            establecer_mensaje('success', 'Rifa eliminada exitosamente');
        } else {
            establecer_mensaje('error', 'Error al eliminar la rifa');
        }
        redirigir('pages/admin/rifas.php');
    }
    mysqli_stmt_close($stmt);
}

// ============================================
// OBTENER LISTA DE RIFAS
// ============================================
$sql = "SELECT tr.*, 
        (SELECT COUNT(*) FROM tablas_numeros WHERE tabla_rifa_id = tr.id) as vendidos
        FROM tablas_rifas tr
        ORDER BY tr.created_at DESC";
$rifas = mysqli_query($conn, $sql);

// Obtener rifa para editar si existe el parámetro
$rifa_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $sql = "SELECT * FROM tablas_rifas WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rifa_editar = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-ticket-perforated"></i> Gestión de Rifas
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
    <!-- Formulario -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-<?php echo $rifa_editar ? 'pencil' : 'plus-circle'; ?>"></i>
                    <?php echo $rifa_editar ? 'Editar Rifa' : 'Nueva Rifa'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <?php if ($rifa_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $rifa_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nombre *</label>
                        <input type="text" class="form-control" name="nombre"
                            value="<?php echo $rifa_editar['nombre'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" rows="3"><?php echo $rifa_editar['descripcion'] ?? ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fecha Desde *</label>
                        <input type="date" class="form-control" name="fecha_desde"
                            value="<?php echo $rifa_editar['fecha_desde'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Fecha Hasta *</label>
                        <input type="date" class="form-control" name="fecha_hasta"
                            value="<?php echo $rifa_editar['fecha_hasta'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Valor por Número *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" name="valor_numero"
                                value="<?php echo $rifa_editar['valor_numero'] ?? ''; ?>"
                                min="0.01" step="0.01" required placeholder="Ej: 2.00">
                        </div>
                        <small class="text-muted">Ingrese el valor en dólares (Ej: 2.00, 5.50, 10.00)</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Cantidad de Números *</label>
                        <input type="number" class="form-control" name="cantidad_numeros"
                            value="<?php echo $rifa_editar['cantidad_numeros'] ?? ''; ?>"
                            min="1" required>
                    </div>

                    <?php if ($rifa_editar): ?>
                        <div class="mb-3">
                            <label class="form-label">Estado *</label>
                            <select class="form-select" name="estado" required>
                                <option value="activa" <?php echo ($rifa_editar['estado'] == 'activa') ? 'selected' : ''; ?>>Activa</option>
                                <option value="finalizada" <?php echo ($rifa_editar['estado'] == 'finalizada') ? 'selected' : ''; ?>>Finalizada</option>
                                <option value="cancelada" <?php echo ($rifa_editar['estado'] == 'cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <?php if ($rifa_editar): ?>
                            <button type="submit" name="actualizar" class="btn btn-primary">
                                <i class="bi bi-save"></i> Actualizar Rifa
                            </button>
                            <a href="rifas.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="crear" class="btn btn-success">
                                <i class="bi bi-plus-circle"></i> Crear Rifa
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Lista de Rifas -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-list"></i> Lista de Rifas</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Fechas</th>
                                <th>Valor</th>
                                <th>Números</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($rifas) > 0): ?>
                                <?php while ($rifa = mysqli_fetch_assoc($rifas)):
                                    $porcentaje = ($rifa['vendidos'] / $rifa['cantidad_numeros']) * 100;
                                ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $rifa['nombre']; ?></strong><br>
                                            <small class="text-muted"><?php echo substr($rifa['descripcion'], 0, 50); ?><?php echo strlen($rifa['descripcion']) > 50 ? '...' : ''; ?></small>
                                        </td>
                                        <td>
                                            <small>
                                                Desde: <?php echo formatear_fecha($rifa['fecha_desde']); ?><br>
                                                Hasta: <?php echo formatear_fecha($rifa['fecha_hasta']); ?>
                                            </small>
                                        </td>
                                        <td><?php echo formatear_dinero($rifa['valor_numero']); ?></td>
                                        <td>
                                            <?php echo $rifa['vendidos']; ?> / <?php echo $rifa['cantidad_numeros']; ?><br>
                                            <div class="progress" style="height: 10px;">
                                                <div class="progress-bar bg-info" style="width: <?php echo $porcentaje; ?>%"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if ($rifa['estado'] == 'activa') $badge_class = 'success';
                                            elseif ($rifa['estado'] == 'finalizada') $badge_class = 'primary';
                                            elseif ($rifa['estado'] == 'cancelada') $badge_class = 'danger';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_class; ?>">
                                                <?php echo ucfirst($rifa['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="rifas.php?editar=<?php echo $rifa['id']; ?>"
                                                    class="btn btn-warning" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($rifa['vendidos'] == 0): ?>
                                                    <a href="rifas.php?eliminar=<?php echo $rifa['id']; ?>"
                                                        class="btn btn-danger delete-confirm" title="Eliminar">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <div class="alert alert-info mb-0">
                                            <i class="bi bi-info-circle"></i> No hay rifas registradas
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

<?php
cerrar_db($conn);
include('../../includes/footer.php');
?>