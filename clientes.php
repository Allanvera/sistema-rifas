<?php

/**
 * GESTIÓN DE CLIENTES - CRUD
 * PHP PROCEDURAL
 */
$page_title = 'Gestión de Clientes';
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

// CREAR NUEVO CLIENTE
if (isset($_POST['crear'])) {
    $nombre = limpiar($_POST['nombre']);
    $cedula = limpiar($_POST['cedula']);
    $telefono = limpiar($_POST['telefono']);
    $email = limpiar($_POST['email']);
    $direccion = limpiar($_POST['direccion']);
    $ciudad = limpiar($_POST['ciudad']);

    $sql = "INSERT INTO clientes (nombre, cedula, telefono, email, direccion, ciudad, activo)
            VALUES (?, ?, ?, ?, ?, ?, 1)";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssss", $nombre, $cedula, $telefono, $email, $direccion, $ciudad);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Cliente creado exitosamente');
        redirigir('pages/admin/clientes.php');
    } else {
        if (mysqli_errno($conn) == 1062) {
            $mensaje = 'Error: La cédula ya está registrada';
        } else {
            $mensaje = 'Error al crear el cliente';
        }
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ACTUALIZAR CLIENTE
if (isset($_POST['actualizar'])) {
    $id = $_POST['id'];
    $nombre = limpiar($_POST['nombre']);
    $cedula = limpiar($_POST['cedula']);
    $telefono = limpiar($_POST['telefono']);
    $email = limpiar($_POST['email']);
    $direccion = limpiar($_POST['direccion']);
    $ciudad = limpiar($_POST['ciudad']);
    $activo = isset($_POST['activo']) ? 1 : 0;

    $sql = "UPDATE clientes SET nombre = ?, cedula = ?, telefono = ?, email = ?, direccion = ?, ciudad = ?, activo = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssii", $nombre, $cedula, $telefono, $email, $direccion, $ciudad, $activo, $id);

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Cliente actualizado exitosamente');
        redirigir('pages/admin/clientes.php');
    } else {
        if (mysqli_errno($conn) == 1062) {
            $mensaje = 'Error: La cédula ya está registrada';
        } else {
            $mensaje = 'Error al actualizar el cliente';
        }
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ELIMINAR CLIENTE (via POST, admite forzar eliminación desvinculando compras)
if (isset($_POST['eliminar'])) {
    $id = intval($_POST['eliminar']);
    $force = isset($_POST['force']) && $_POST['force'] == '1';

    // Verificar si el cliente tiene números comprados
    $sql = "SELECT COUNT(*) as total FROM tablas_numeros WHERE cliente_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($row['total'] > 0 && !$force) {
        establecer_mensaje('warning', 'El cliente tiene compras. Confirme eliminación forzada para desvincular sus compras.');
        redirigir('pages/admin/clientes.php');
    }

    // Si force == true, desvincular compras (establecer cliente_id=NULL) y luego borrar cliente
    mysqli_begin_transaction($conn);
    try {
        if ($row['total'] > 0 && $force) {
            $sql_upd = "UPDATE tablas_numeros SET cliente_id = NULL WHERE cliente_id = ?";
            $stmt_upd = mysqli_prepare($conn, $sql_upd);
            mysqli_stmt_bind_param($stmt_upd, "i", $id);
            mysqli_stmt_execute($stmt_upd);
            mysqli_stmt_close($stmt_upd);
        }

        $sql_del = "DELETE FROM clientes WHERE id = ?";
        $stmt_del = mysqli_prepare($conn, $sql_del);
        mysqli_stmt_bind_param($stmt_del, "i", $id);
        if (!mysqli_stmt_execute($stmt_del)) {
            throw new Exception('Error al eliminar cliente');
        }
        mysqli_stmt_close($stmt_del);

        mysqli_commit($conn);
        establecer_mensaje('success', 'Cliente eliminado exitosamente');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        establecer_mensaje('danger', 'Error al eliminar el cliente');
    }
    redirigir('pages/admin/clientes.php');
}

// ============================================
// OBTENER CLIENTE PARA EDITAR
// ============================================
$cliente_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $sql = "SELECT * FROM clientes WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $cliente_editar = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}

// ============================================
// OBTENER LISTA DE CLIENTES
// ============================================
$sql = "SELECT c.*,
        (SELECT COUNT(*) FROM tablas_numeros WHERE cliente_id = c.id) as numeros_comprados,
        (SELECT SUM(tr.valor_numero) FROM tablas_numeros tn
         INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
         WHERE tn.cliente_id = c.id) as total_gastado
        FROM clientes c
        ORDER BY c.created_at DESC";
$clientes = mysqli_query($conn, $sql);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-people-fill"></i> Gestión de Clientes
        </h2>
    </div>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php
$mensaje_sesion = obtener_mensaje();
if ($mensaje_sesion):
?>
    <div class="alert alert-<?php echo $mensaje_sesion['tipo']; ?> alert-dismissible fade show">
        <?php echo $mensaje_sesion['texto']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Formulario de Cliente -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0">
                    <i class="bi bi-<?php echo $cliente_editar ? 'pencil' : 'person-plus'; ?>"></i>
                    <?php echo $cliente_editar ? 'Editar Cliente' : 'Nuevo Cliente'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <?php if ($cliente_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $cliente_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" name="nombre"
                            value="<?php echo $cliente_editar['nombre'] ?? ''; ?>" required
                            placeholder="Ej: Juan Pérez">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Cédula/RUC</label>
                        <input type="text" class="form-control" name="cedula"
                            value="<?php echo $cliente_editar['cedula'] ?? ''; ?>"
                            placeholder="0912345678" maxlength="20">
                        <small class="text-muted">Opcional - Debe ser único</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Teléfono *</label>
                        <input type="text" class="form-control" name="telefono"
                            value="<?php echo $cliente_editar['telefono'] ?? ''; ?>" required
                            placeholder="0999999999">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email"
                            value="<?php echo $cliente_editar['email'] ?? ''; ?>"
                            placeholder="ejemplo@correo.com">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Ciudad</label>
                        <input type="text" class="form-control" name="ciudad"
                            value="<?php echo $cliente_editar['ciudad'] ?? ''; ?>"
                            placeholder="Ej: Guayaquil, Quito, Cuenca">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="direccion" rows="2"
                            placeholder="Dirección del cliente"><?php echo $cliente_editar['direccion'] ?? ''; ?></textarea>
                    </div>

                    <?php if ($cliente_editar): ?>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="activo" id="activo"
                                    <?php echo ($cliente_editar['activo']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="activo">
                                    Cliente Activo
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <?php if ($cliente_editar): ?>
                            <button type="submit" name="actualizar" class="btn btn-primary">
                                <i class="bi bi-save"></i> Actualizar Cliente
                            </button>
                            <a href="clientes.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="crear" class="btn btn-success">
                                <i class="bi bi-person-plus"></i> Crear Cliente
                            </button>
                        <?php endif; ?>
                    </div>


                </form>
            </div>
        </div>
    </div>

    <!-- Lista de Clientes -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0">
                    <i class="bi bi-list"></i> Lista de Clientes
                </h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($clientes) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Cédula</th>
                                    <th>Teléfono</th>
                                    <th>Ciudad</th>
                                    <th>Números Comprados</th>
                                    <th>Total Gastado</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($cliente = mysqli_fetch_assoc($clientes)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $cliente['nombre']; ?></strong>
                                            <?php if ($cliente['email']): ?>
                                                <br><small class="text-muted">
                                                    <i class="bi bi-envelope"></i> <?php echo $cliente['email']; ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($cliente['cedula']): ?>
                                                <small><?php echo $cliente['cedula']; ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <i class="bi bi-telephone"></i> <?php echo $cliente['telefono']; ?>
                                        </td>
                                        <td>
                                            <?php if ($cliente['ciudad']): ?>
                                                <small><?php echo $cliente['ciudad']; ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-info">
                                                <?php echo $cliente['numeros_comprados']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($cliente['total_gastado']): ?>
                                                <strong><?php echo formatear_dinero($cliente['total_gastado']); ?></strong>
                                            <?php else: ?>
                                                <span class="text-muted">$0.00</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($cliente['activo']): ?>
                                                <span class="badge bg-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="clientes.php?editar=<?php echo $cliente['id']; ?>"
                                                    class="btn btn-warning" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>

                                                <form method="POST" action="clientes.php" class="d-inline">
                                                    <input type="hidden" name="eliminar" value="<?php echo $cliente['id']; ?>">
                                                    <input type="hidden" name="force" value="0">
                                                    <button type="submit" class="btn btn-danger btn-delete" title="Eliminar"
                                                            data-numeros="<?php echo $cliente['numeros_comprados']; ?>">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle"></i> No hay clientes registrados aún.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
    // Confirmación de eliminación y soporte para eliminación forzada
    document.querySelectorAll('.btn-delete').forEach(function(button) {
        button.addEventListener('click', function(e) {
            var numeros = parseInt(button.getAttribute('data-numeros') || '0', 10);
            if (numeros > 0) {
                e.preventDefault();
                var msg = 'El cliente tiene ' + numeros + ' números comprados.\n¿Desea forzar la eliminación y desvincular sus compras? Esta acción no se puede deshacer.';
                if (confirm(msg)) {
                    var form = button.closest('form');
                    var inputForce = form.querySelector('input[name="force"]');
                    if (inputForce) inputForce.value = '1';
                    form.submit();
                }
            } else {
                if (!confirm('¿Está seguro de eliminar este cliente? Esta acción no se puede deshacer.')) {
                    e.preventDefault();
                }
            }
        });
    });

    // Validación de formulario
    (function() {
        'use strict';
        var forms = document.querySelectorAll('.needs-validation');
        Array.prototype.slice.call(forms).forEach(function(form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    })();
</script>

<?php
cerrar_db($conn);
include('../../includes/footer.php');
?>