<?php

/**
 * GESTIÓN DE USUARIOS - CRUD
 * PHP PROCEDURAL
 */
$page_title = 'Gestión de Usuarios';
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

// CREAR NUEVO USUARIO
if (isset($_POST['crear'])) {
    $nombre = limpiar($_POST['nombre']);
    $nombre_usuario = limpiar($_POST['nombre_usuario']);
    $contrasena = $_POST['contrasena'];
    $rol_id = $_POST['rol_id'];
    $email = limpiar($_POST['email']);
    $telefono = limpiar($_POST['telefono']);

    // Verificar si el nombre de usuario ya existe
    $sql = "SELECT id FROM usuarios WHERE nombre_usuario = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $nombre_usuario);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $mensaje = 'El nombre de usuario ya existe';
        $tipo_mensaje = 'danger';
    } else {
        // Hash de la contraseña
        $contrasena_hash = password_hash($contrasena, PASSWORD_DEFAULT);

        $sql = "INSERT INTO usuarios (nombre, nombre_usuario, contrasena, rol_id, email, telefono, activo) 
                VALUES (?, ?, ?, ?, ?, ?, 1)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssiss", $nombre, $nombre_usuario, $contrasena_hash, $rol_id, $email, $telefono);

        if (mysqli_stmt_execute($stmt)) {
            establecer_mensaje('success', 'Usuario creado exitosamente');
            redirigir('pages/admin/usuarios.php');
        } else {
            $mensaje = 'Error al crear el usuario';
            $tipo_mensaje = 'danger';
        }
    }
    mysqli_stmt_close($stmt);
}

// ACTUALIZAR USUARIO
if (isset($_POST['actualizar'])) {
    $id = $_POST['id'];
    $nombre = limpiar($_POST['nombre']);
    $nombre_usuario = limpiar($_POST['nombre_usuario']);
    $rol_id = $_POST['rol_id'];
    $email = limpiar($_POST['email']);
    $telefono = limpiar($_POST['telefono']);
    $activo = isset($_POST['activo']) ? 1 : 0;

    // Si se proporciona nueva contraseña
    if (!empty($_POST['contrasena'])) {
        $contrasena_hash = password_hash($_POST['contrasena'], PASSWORD_DEFAULT);
        $sql = "UPDATE usuarios 
                SET nombre = ?, nombre_usuario = ?, contrasena = ?, rol_id = ?, 
                    email = ?, telefono = ?, activo = ?
                WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssissii", $nombre, $nombre_usuario, $contrasena_hash, $rol_id, $email, $telefono, $activo, $id);
    } else {
        $sql = "UPDATE usuarios 
                SET nombre = ?, nombre_usuario = ?, rol_id = ?, 
                    email = ?, telefono = ?, activo = ?
                WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssissii", $nombre, $nombre_usuario, $rol_id, $email, $telefono, $activo, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Usuario actualizado exitosamente');
        redirigir('pages/admin/usuarios.php');
    } else {
        $mensaje = 'Error al actualizar el usuario';
        $tipo_mensaje = 'danger';
    }
    mysqli_stmt_close($stmt);
}

// ELIMINAR USUARIO
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];

    // No permitir eliminar el usuario actual
    if ($id == $_SESSION['user_id']) {
        establecer_mensaje('warning', 'No puedes eliminar tu propio usuario');
        redirigir('pages/admin/usuarios.php');
    }

    // Verificar si tiene números vendidos
    $sql = "SELECT COUNT(*) as total FROM tablas_numeros WHERE usuario_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if ($row['total'] > 0) {
        establecer_mensaje('warning', 'No se puede eliminar un usuario con números vendidos. Desactívalo en su lugar.');
        redirigir('pages/admin/usuarios.php');
    } else {
        $sql = "DELETE FROM usuarios WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            establecer_mensaje('success', 'Usuario eliminado exitosamente');
        } else {
            establecer_mensaje('error', 'Error al eliminar el usuario');
        }
        redirigir('pages/admin/usuarios.php');
    }
    mysqli_stmt_close($stmt);
}

// ============================================
// OBTENER LISTA DE USUARIOS Y ROLES
// ============================================
$sql = "SELECT u.*, r.nombre as rol_nombre
        FROM usuarios u
        INNER JOIN roles r ON u.rol_id = r.id
        ORDER BY u.created_at DESC";
$usuarios = mysqli_query($conn, $sql);

// Obtener roles para el select
$sql = "SELECT * FROM roles ORDER BY nombre";
$roles = mysqli_query($conn, $sql);

// Obtener usuario para editar si existe el parámetro
$usuario_editar = null;
if (isset($_GET['editar'])) {
    $id = $_GET['editar'];
    $sql = "SELECT * FROM usuarios WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $usuario_editar = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
}
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-people"></i> Gestión de Usuarios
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
                    <i class="bi bi-<?php echo $usuario_editar ? 'pencil' : 'plus-circle'; ?>"></i>
                    <?php echo $usuario_editar ? 'Editar Usuario' : 'Nuevo Usuario'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <?php if ($usuario_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $usuario_editar['id']; ?>">
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nombre Completo *</label>
                        <input type="text" class="form-control" name="nombre"
                            value="<?php echo $usuario_editar['nombre'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Nombre de Usuario *</label>
                        <input type="text" class="form-control" name="nombre_usuario"
                            value="<?php echo $usuario_editar['nombre_usuario'] ?? ''; ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Contraseña <?php echo $usuario_editar ? '(dejar vacío para no cambiar)' : '*'; ?>
                        </label>
                        <div class="input-group">
                            <input type="password" class="form-control" name="contrasena"
                                id="contrasena" <?php echo !$usuario_editar ? 'required' : ''; ?>>
                            <button class="btn btn-outline-secondary" type="button"
                                onclick="togglePassword('contrasena', 'toggleIcon')">
                                <i class="bi bi-eye" id="toggleIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Rol *</label>
                        <select class="form-select" name="rol_id" required>
                            <option value="">Seleccione un rol</option>
                            <?php
                            mysqli_data_seek($roles, 0); // Reiniciar puntero
                            while ($rol = mysqli_fetch_assoc($roles)):
                            ?>
                                <option value="<?php echo $rol['id']; ?>"
                                    <?php echo (isset($usuario_editar) && $usuario_editar['rol_id'] == $rol['id']) ? 'selected' : ''; ?>>
                                    <?php echo $rol['nombre']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email"
                            value="<?php echo $usuario_editar['email'] ?? ''; ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Teléfono</label>
                        <input type="text" class="form-control" name="telefono"
                            value="<?php echo $usuario_editar['telefono'] ?? ''; ?>">
                    </div>

                    <?php if ($usuario_editar): ?>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="activo"
                                    id="activo" <?php echo $usuario_editar['activo'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="activo">
                                    Usuario Activo
                                </label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="d-grid gap-2">
                        <?php if ($usuario_editar): ?>
                            <button type="submit" name="actualizar" class="btn btn-primary">
                                <i class="bi bi-save"></i> Actualizar Usuario
                            </button>
                            <a href="usuarios.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Cancelar
                            </a>
                        <?php else: ?>
                            <button type="submit" name="crear" class="btn btn-success">
                                <i class="bi bi-plus-circle"></i> Crear Usuario
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Lista de Usuarios -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-list"></i> Lista de Usuarios</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Rol</th>
                                <th>Contacto</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            mysqli_data_seek($usuarios, 0); // Reiniciar puntero
                            if (mysqli_num_rows($usuarios) > 0):
                            ?>
                                <?php while ($usuario = mysqli_fetch_assoc($usuarios)): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $usuario['nombre']; ?></strong><br>
                                            <small class="text-muted">
                                                <i class="bi bi-person"></i> <?php echo $usuario['nombre_usuario']; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php
                                            $badge_rol = 'secondary';
                                            if ($usuario['rol_nombre'] == 'Administrador') $badge_rol = 'danger';
                                            elseif ($usuario['rol_nombre'] == 'Vendedor') $badge_rol = 'primary';
                                            elseif ($usuario['rol_nombre'] == 'Cliente') $badge_rol = 'info';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_rol; ?>">
                                                <?php echo $usuario['rol_nombre']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small>
                                                <?php if ($usuario['email']): ?>
                                                    <i class="bi bi-envelope"></i> <?php echo $usuario['email']; ?><br>
                                                <?php endif; ?>
                                                <?php if ($usuario['telefono']): ?>
                                                    <i class="bi bi-telephone"></i> <?php echo $usuario['telefono']; ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($usuario['activo']): ?>
                                                <span class="badge bg-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="usuarios.php?editar=<?php echo $usuario['id']; ?>"
                                                    class="btn btn-warning" title="Editar">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                                    <a href="usuarios.php?eliminar=<?php echo $usuario['id']; ?>"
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
                                            <i class="bi bi-info-circle"></i> No hay usuarios registrados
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