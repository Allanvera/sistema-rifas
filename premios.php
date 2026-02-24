<?php

/**
 * GESTIÓN DE PREMIOS - CRUD
 * PHP PROCEDURAL
 */
$page_title = 'Gestión de Premios';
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

// CREAR NUEVO PREMIO
if (isset($_POST['crear'])) {
    $nombre = limpiar($_POST['nombre']);
    $descripcion = limpiar($_POST['descripcion']);
    $valor = $_POST['valor'];

    $sql = "INSERT INTO premios (nombre, descripcion, valor) VALUES (?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssd", $nombre, $descripcion, $valor);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Premio creado exitosamente');
        redirigir('pages/admin/premios.php');
    } else {
        $mensaje = 'Error al crear el premio';
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ACTUALIZAR PREMIO
if (isset($_POST['actualizar'])) {
    $id = $_POST['id'];
    $nombre = limpiar($_POST['nombre']);
    $descripcion = limpiar($_POST['descripcion']);
    $valor = $_POST['valor'];

    $sql = "UPDATE premios SET nombre = ?, descripcion = ?, valor = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssdi", $nombre, $descripcion, $valor, $id);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Premio actualizado exitosamente');
        redirigir('pages/admin/premios.php');
    } else {
        $mensaje = 'Error al actualizar el premio';
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ELIMINAR PREMIO
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    // Verificar si está asignado a alguna rifa
    $sql = "SELECT COUNT(*) as total FROM tablas_premios WHERE premio_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row['total'] > 0) {
        establecer_mensaje('warning', 'No se puede eliminar un premio asignado a rifas');
        redirigir('pages/admin/premios.php');
    } else {
        $sql = "DELETE FROM premios WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            establecer_mensaje('success', 'Premio eliminado exitosamente');
        } else {
            establecer_mensaje('error', 'Error al eliminar el premio');
        }
        redirigir('pages/admin/premios.php');
    }
    mysqli_stmt_close($stmt);
}

// ============================================
// OBTENER LISTA DE PREMIOS
// ============================================
$sql = "SELECT p.*, 
        (SELECT COUNT(*) FROM tablas_premios WHERE premio_id = p.id) as veces_asignado
        FROM premios p
        ORDER BY p.valor DESC";
$premios = mysqli_query($conn, $sql);

// Obtener premio para editar si existe el parámetro
$premio_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $sql = "SELECT * FROM premios WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $premio_editar = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-trophy"></i> Gestión de Premios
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
                    <i class="bi bi-<?php echo $premio_editar ? 'pencil' : 'plus-circle'; ?>"></i>
                    <?php echo $premio_editar ? 'Editar Premio' : 'Nuevo Premio'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <?php if ($premio_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $premio_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nombre del Premio *</label>
                        <input type="text" class="form-control" name="nombre"
                            value="<?php echo $premio_editar['nombre'] ?? ''; ?>"
                            placeholder="Ej: Primer Premio" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción</label>
                        <textarea class="form-control" name="descripcion" rows="3"
                            placeholder="Descripción del premio"><?php echo $premio_editar['descripcion'] ?? ''; ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Valor del Premio *</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" class="form-control" name="valor"
                                value="<?php echo $premio_editar['valor'] ?? ''; ?>"
                                min="0.01" step="0.01" placeholder="Ej: 100.00" required>
                        </div>
                        <small class="text-muted">Ingrese el valor en dólares (Ej: 50.00, 100.00, 500.00)</small>
                    </div>

                    <div class="d-grid gap-2">
                        <?php if ($premio_editar): ?>
                            <button type="submit" name="actualizar" class="btn btn-primary">
                                <i class="bi bi-save"></i> Actualizar Premio
                            </button>
                            <a href="premios.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="crear" class="btn btn-success">
                                <i class="bi bi-plus-circle"></i> Crear Premio
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Lista de Premios -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-list"></i> Lista de Premios</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Descripción</th>
                                <th>Valor</th>
                                <th>Veces Asignado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($premios) > 0): ?>
                                <?php while ($premio = mysqli_fetch_assoc($premios)): ?>
                                    <tr>
                                        <td>
                                            <i class="bi bi-trophy-fill text-warning"></i>
                                            <strong><?php echo $premio['nombre']; ?></strong>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                <?php echo substr($premio['descripcion'], 0, 60); ?>
                                                <?php echo strlen($premio['descripcion']) > 60 ? '...' : ''; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <strong class="text-success">
                                                <?php echo formatear_dinero($premio['valor']); ?>
                                            </strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-info">
                                                <?php echo $premio['veces_asignado']; ?> veces
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="premios.php?editar=<?php echo $premio['id']; ?>"
                                                    class="btn btn-warning" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($premio['veces_asignado'] == 0): ?>
                                                    <a href="premios.php?eliminar=<?php echo $premio['id']; ?>"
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
                                    <td colspan="5" class="text-center">
                                        <div class="alert alert-info mb-0">
                                            <i class="bi bi-info-circle"></i> No hay premios registrados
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