<?php

/**
 * VENTA DE NÚMEROS DE RIFAS
 * PHP PROCEDURAL
 */
$page_title = 'Vender Números';
include('../../includes/header.php');

// Verificar que sea vendedor o administrador
if (!tiene_rol('Vendedor') && !tiene_rol('Administrador')) {
    establecer_mensaje('error', 'No tienes permisos para acceder a esta página');
    redirigir('index.php');
}

// Conectar a la base de datos
$conn = conectar_db();

$mensaje = '';
$tipo_mensaje = '';

// ============================================
// ACCIONES DE VENTA (eliminar / marcar pagado)
// ============================================
if (isset($_POST['eliminar_venta'])) {
    $venta_id = intval($_POST['eliminar_venta']);

    // Verificar que la venta exista y la rifa no esté finalizada
    $sql = "SELECT tn.id, tr.estado FROM tablas_numeros tn INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id WHERE tn.id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $venta_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $venta_row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$venta_row) {
        establecer_mensaje('danger', 'Venta no encontrada');
        redirigir('pages/vendedor/vender.php');
    }

    if ($venta_row['estado'] == 'finalizada') {
        establecer_mensaje('warning', 'No se puede eliminar una venta de una rifa finalizada');
        redirigir('pages/vendedor/vender.php');
    }

    $sql = "DELETE FROM tablas_numeros WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $venta_id);
    if (mysqli_stmt_execute($stmt)) {
        establecer_mensaje('success', 'Venta eliminada correctamente');
    } else {
        establecer_mensaje('danger', 'Error al eliminar la venta');
    }
    mysqli_stmt_close($stmt);
    redirigir('pages/vendedor/vender.php');
}

if (isset($_POST['toggle_pagado'])) {
    $venta_id = intval($_POST['toggle_pagado']);
    $nuevo_estado = isset($_POST['pagado']) && $_POST['pagado'] == '1' ? 1 : 0;
    $monto = isset($_POST['monto_pagado']) ? floatval($_POST['monto_pagado']) : null;

    $sql = "SELECT tn.id, tr.estado FROM tablas_numeros tn INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id WHERE tn.id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $venta_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $venta_row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$venta_row) {
        establecer_mensaje('danger', 'Venta no encontrada');
        redirigir('pages/vendedor/vender.php');
    }

    if ($venta_row['estado'] == 'finalizada') {
        establecer_mensaje('warning', 'No se puede cambiar el estado de pago de una venta de una rifa finalizada');
        redirigir('pages/vendedor/vender.php');
    }

    // Use separate execution to handle nullable monto
    if ($monto === null) {
        $sql_upd = "UPDATE tablas_numeros SET pagado = ?, monto_pagado = NULL WHERE id = ?";
        $stmt_upd = mysqli_prepare($conn, $sql_upd);
        mysqli_stmt_bind_param($stmt_upd, "ii", $nuevo_estado, $venta_id);
    } else {
        $sql_upd = "UPDATE tablas_numeros SET pagado = ?, monto_pagado = ? WHERE id = ?";
        $stmt_upd = mysqli_prepare($conn, $sql_upd);
        mysqli_stmt_bind_param($stmt_upd, "idi", $nuevo_estado, $monto, $venta_id);
    }

    if (mysqli_stmt_execute($stmt_upd)) {
        establecer_mensaje('success', 'Estado de pago actualizado');
    } else {
        establecer_mensaje('danger', 'Error al actualizar el estado de pago');
    }
    mysqli_stmt_close($stmt_upd);
    redirigir('pages/vendedor/vender.php');
}

// ============================================
// PROCESAR VENTA
// ============================================
if (isset($_POST['vender'])) {
    $rifa_id = $_POST['rifa_id'];
    $cliente_id = $_POST['cliente_id'];
    $numeros = $_POST['numeros']; // Array de números
    $cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 0;

    // Si no se enviaron números pero se solicitó una cantidad, generar lista automática
    if ((empty($numeros) || !is_array($numeros)) && $cantidad > 0) {
        // Obtener números ya vendidos para esta rifa
        $sql = "SELECT numero FROM tablas_numeros WHERE tabla_rifa_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $vendidos_arr = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $vendidos_arr[] = intval($row['numero']);
        }
        mysqli_stmt_close($stmt);

        // Obtener cantidad total de números de la rifa
        $sql = "SELECT cantidad_numeros FROM tablas_rifas WHERE id = ? LIMIT 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $total_numeros = ($rowr = mysqli_fetch_assoc($res)) ? intval($rowr['cantidad_numeros']) : 0;
        mysqli_stmt_close($stmt);

        $numeros = [];
        for ($i = 1; $i <= $total_numeros && count($numeros) < $cantidad; $i++) {
            if (!in_array($i, $vendidos_arr)) {
                $numeros[] = $i;
            }
        }

        if (count($numeros) == 0) {
            $mensaje = 'No hay números disponibles para asignar';
            $tipo_mensaje = 'warning';
        }
    }

    if (empty($numeros)) {
        $mensaje = 'Debe seleccionar al menos un número';
        $tipo_mensaje = 'warning';
    } else {
        // Iniciar transacción
        mysqli_begin_transaction($conn);

        try {
            $vendidos = 0;
            $duplicados = 0;

            foreach ($numeros as $numero) {
                // Verificar si el número ya está vendido
                $sql = "SELECT id FROM tablas_numeros WHERE tabla_rifa_id = ? AND numero = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ii", $rifa_id, $numero);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {
                    $duplicados++;
                } else {
                    // Insertar número vendido
                    $sql = "INSERT INTO tablas_numeros (tabla_rifa_id, cliente_id, numero, pagado)
                            VALUES (?, ?, ?, 1)";
                    $stmt = mysqli_prepare($conn, $sql);
                    mysqli_stmt_bind_param($stmt, "iii", $rifa_id, $cliente_id, $numero);
                    mysqli_stmt_execute($stmt);
                    $vendidos++;
                }
                mysqli_stmt_close($stmt);
            }

            // Confirmar transacción
            mysqli_commit($conn);

            if ($vendidos > 0) {
                establecer_mensaje('success', "Se vendieron $vendidos número(s) exitosamente" .
                    ($duplicados > 0 ? ". $duplicados número(s) ya estaban vendidos." : ""));
            } else {
                establecer_mensaje('warning', 'Todos los números seleccionados ya estaban vendidos');
            }
            redirigir('pages/vendedor/vender.php');
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            mysqli_rollback($conn);
            $mensaje = 'Error al procesar la venta: ' . $e->getMessage();
            $tipo_mensaje = 'danger';
        }
    }
}

// ============================================
// OBTENER RIFAS ACTIVAS
// ============================================
$sql = "SELECT * FROM tablas_rifas WHERE estado = 'activa' ORDER BY fecha_hasta ASC";
$rifas_activas = mysqli_query($conn, $sql);

// ============================================
// OBTENER CLIENTES
// ============================================
$sql = "SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre";
$clientes = mysqli_query($conn, $sql);

// ============================================
// OBTENER NÚMEROS DISPONIBLES SI SE SELECCIONÓ UNA RIFA
// ============================================
$rifa_seleccionada = null;
$numeros_vendidos = [];

if (isset($_GET['rifa_id'])) {
    $rifa_id = $_GET['rifa_id'];

    // Obtener datos de la rifa
    $sql = "SELECT * FROM tablas_rifas WHERE id = ? AND estado = 'activa'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $rifa_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $rifa_seleccionada = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($rifa_seleccionada) {
        // Obtener números ya vendidos con información del cliente
        $sql = "SELECT tn.numero, c.nombre as cliente_nombre
                FROM tablas_numeros tn
                INNER JOIN clientes c ON tn.cliente_id = c.id
                WHERE tn.tabla_rifa_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $rifa_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $numeros_vendidos = [];
        $numeros_con_cliente = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $numeros_vendidos[] = $row['numero'];
            $numeros_con_cliente[$row['numero']] = $row['cliente_nombre'];
        }
        mysqli_stmt_close($stmt);
    }
}

// ============================================
// OBTENER ÚLTIMAS VENTAS
// ============================================
$sql = "SELECT tn.*, tr.nombre as rifa, c.nombre as cliente, c.telefono as cliente_telefono
        FROM tablas_numeros tn
        INNER JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
        INNER JOIN clientes c ON tn.cliente_id = c.id
        ORDER BY tn.fecha_compra DESC
        LIMIT 20";
$ultimas_ventas = mysqli_query($conn, $sql);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4">
            <i class="bi bi-cart-plus"></i> Vender Números de Rifas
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
                <h5 class="mb-0"><i class="bi bi-ticket"></i> Seleccionar Rifa</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($rifas_activas) > 0): ?>
                    <div class="row">
                        <?php
                        mysqli_data_seek($rifas_activas, 0);
                        while ($rifa = mysqli_fetch_assoc($rifas_activas)):
                            // Contar números vendidos
                            $sql = "SELECT COUNT(*) as vendidos FROM tablas_numeros WHERE tabla_rifa_id = " . $rifa['id'];
                            $result = mysqli_query($conn, $sql);
                            $vendidos = mysqli_fetch_assoc($result)['vendidos'];
                            $disponibles = $rifa['cantidad_numeros'] - $vendidos;
                            $porcentaje = ($vendidos / $rifa['cantidad_numeros']) * 100;
                        ?>
                            <div class="col-md-4 mb-3">
                                <div class="card h-100 <?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'border-primary' : ''; ?>">
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo $rifa['nombre']; ?></h5>
                                        <p class="card-text">
                                            <small class="text-muted"><?php echo substr($rifa['descripcion'], 0, 80); ?></small>
                                        </p>
                                        <ul class="list-unstyled">
                                            <li><i class="bi bi-calendar"></i> Hasta: <?php echo formatear_fecha($rifa['fecha_hasta']); ?></li>
                                            <li><i class="bi bi-cash"></i> Valor: <?php echo formatear_dinero($rifa['valor_numero']); ?></li>
                                            <li><i class="bi bi-check-circle"></i> Disponibles: <strong><?php echo $disponibles; ?></strong> / <?php echo $rifa['cantidad_numeros']; ?></li>
                                        </ul>
                                        <div class="progress mb-3" style="height: 20px;">
                                            <div class="progress-bar bg-info" style="width: <?php echo $porcentaje; ?>%">
                                                <?php echo number_format($porcentaje, 1); ?>%
                                            </div>
                                        </div>
                                        <a href="vender.php?rifa_id=<?php echo $rifa['id']; ?>"
                                            class="btn btn-<?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'success' : 'primary'; ?> w-100">
                                            <i class="bi bi-<?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'check-circle' : 'arrow-right'; ?>"></i>
                                            <?php echo ($rifa_seleccionada && $rifa_seleccionada['id'] == $rifa['id']) ? 'Seleccionada' : 'Seleccionar'; ?>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-exclamation-triangle"></i> No hay rifas activas en este momento
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($rifa_seleccionada): ?>
    <div class="row">
        <!-- Formulario de Venta -->
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-cart-check"></i> Vender Números - <?php echo $rifa_seleccionada['nombre']; ?></h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="formVenta">
                        <input type="hidden" name="rifa_id" value="<?php echo $rifa_seleccionada['id']; ?>">

                        <div class="mb-3">
                            <label class="form-label">Cliente *</label>
                            <select class="form-select" name="cliente_id" id="selectCliente" required>
                                <option value="">Seleccione un cliente</option>
                                <?php
                                mysqli_data_seek($clientes, 0);
                                while ($cliente = mysqli_fetch_assoc($clientes)):
                                ?>
                                    <option value="<?php echo $cliente['id']; ?>"
                                        data-telefono="<?php echo htmlspecialchars($cliente['telefono'] ?? ''); ?>"
                                        data-email="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>">
                                        <?php echo $cliente['nombre']; ?>
                                        <?php if ($cliente['telefono']): ?>
                                            - Tel: <?php echo $cliente['telefono']; ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                            <div id="infoCliente" class="mt-2" style="display: none;">
                                <div class="alert alert-info mb-0">
                                    <strong><i class="bi bi-person"></i> Información del Cliente:</strong><br>
                                    <span id="clienteNombre"></span><br>
                                    <span id="clienteTelefono"></span><br>
                                    <span id="clienteEmail"></span>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Seleccionar Números *</label>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                Haga clic en los números disponibles para seleccionarlos (del 1 al <?php echo $rifa_seleccionada['cantidad_numeros']; ?>).
                                Los números en <span class="badge bg-secondary">gris</span> ya están vendidos.
                                Pase el cursor sobre un número vendido para ver el nombre del cliente.
                            </div>

                            <div class="mb-3 row g-2">
                                <div class="col-auto">
                                    <label class="form-label">Cantidad a asignar automáticamente</label>
                                    <input type="number" min="1" max="<?php echo $rifa_seleccionada['cantidad_numeros']; ?>" class="form-control" id="inputCantidad" name="cantidad" placeholder="Ej: 3">
                                </div>
                                <div class="col-auto align-self-end">
                                    <button type="button" class="btn btn-outline-primary mt-2" onclick="autoSeleccionar()">
                                        <i class="bi bi-magic"></i> Asignar automáticamente
                                    </button>
                                </div>
                            </div>

                            <div id="numerosGrid" class="border rounded p-3" style="max-height: 400px; overflow-y: auto;">
                                <div class="row g-2">
                                    <?php for ($i = 1; $i <= $rifa_seleccionada['cantidad_numeros']; $i++):
                                        $vendido = in_array($i, $numeros_vendidos);
                                        $cliente_nombre = isset($numeros_con_cliente[$i]) ? $numeros_con_cliente[$i] : '';
                                    ?>
                                        <div class="col-2 col-md-1">
                                            <?php if ($vendido): ?>
                                                <div class="btn btn-sm btn-secondary w-100 disabled position-relative"
                                                    title="Vendido a: <?php echo htmlspecialchars($cliente_nombre); ?>"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-placement="top">
                                                    <?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                                                    <i class="bi bi-person-fill position-absolute top-0 end-0" style="font-size: 0.6rem;"></i>
                                                </div>
                                            <?php else: ?>
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-primary w-100 numero-btn"
                                                    data-numero="<?php echo $i; ?>"
                                                    onclick="toggleNumero(this, <?php echo $i; ?>)">
                                                    <?php echo str_pad($i, 2, '0', STR_PAD_LEFT); ?>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php endfor; ?>
                                </div>
                            </div>

                            <div id="numerosSeleccionados" class="mt-3">
                                <strong>Números seleccionados:</strong>
                                <span id="listaNumeros" class="text-muted">Ninguno</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="alert alert-success">
                                <strong>Total a pagar:</strong>
                                <span id="totalPagar" class="fs-4"><?php echo formatear_dinero(0); ?></span>
                            </div>
                        </div>

                        <div class="d-grid">
                            <button type="submit" name="vender" class="btn btn-success btn-lg" id="btnVender" disabled>
                                <i class="bi bi-cart-check"></i> Realizar Venta
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Últimas Ventas -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Últimas Ventas</h5>
                </div>
                <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                    <?php if (mysqli_num_rows($ultimas_ventas) > 0): ?>
                        <ul class="list-group list-group-flush">
                            <?php while ($venta = mysqli_fetch_assoc($ultimas_ventas)): ?>
                                <li class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?php echo $venta['rifa']; ?></strong>
                                            <?php if ($venta['pagado']): ?>
                                                <span class="badge bg-success ms-2">Pagado</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning ms-2">Pendiente</span>
                                            <?php endif; ?>
                                            <br>
                                            <small class="text-muted">
                                                <i class="bi bi-person"></i> <?php echo $venta['cliente']; ?><br>
                                                <?php if ($venta['cliente_telefono']): ?>
                                                    <i class="bi bi-telephone"></i> <?php echo $venta['cliente_telefono']; ?><br>
                                                <?php endif; ?>
                                                <i class="bi bi-hash"></i> Número:
                                                <span class="badge bg-primary"><?php echo str_pad($venta['numero'], 2, '0', STR_PAD_LEFT); ?></span>
                                                <?php if (!is_null($venta['monto_pagado']) && $venta['monto_pagado'] > 0): ?>
                                                    <small class="text-muted"> - <?php echo formatear_dinero($venta['monto_pagado']); ?></small>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                        <div class="text-end">
                                            <small class="text-muted d-block mb-2">
                                                <?php echo formatear_fecha_hora($venta['fecha_compra'], 'd/m H:i'); ?>
                                            </small>

                                            <div class="btn-group" role="group">
                                                <form method="POST" action="" class="d-inline">
                                                    <input type="hidden" name="toggle_pagado" value="<?php echo $venta['id']; ?>">
                                                    <input type="hidden" name="pagado" value="<?php echo $venta['pagado'] ? '0' : '1'; ?>">
                                                    <input type="hidden" name="monto_pagado" value="<?php echo $venta['pagado'] ? '0' : ($venta['monto_pagado'] ?? 0); ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-<?php echo $venta['pagado'] ? 'secondary' : 'success'; ?>">
                                                        <i class="bi <?php echo $venta['pagado'] ? 'bi-x-circle' : 'bi-cash-stack'; ?>"></i>
                                                    </button>
                                                </form>

                                                <form method="POST" action="" class="d-inline form-eliminar-venta">
                                                    <input type="hidden" name="eliminar_venta" value="<?php echo $venta['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    <?php else: ?>
                        <div class="alert alert-info mb-0">
                            <i class="bi bi-info-circle"></i> No hay ventas registradas
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // Array para almacenar números seleccionados
    let numerosSeleccionados = [];
    const valorNumero = <?php echo $rifa_seleccionada ? $rifa_seleccionada['valor_numero'] : 0; ?>;

    /**
     * Toggle selección de número
     */
    function toggleNumero(btn, numero) {
        const index = numerosSeleccionados.indexOf(numero);

        if (index > -1) {
            // Deseleccionar
            numerosSeleccionados.splice(index, 1);
            btn.classList.remove('btn-success');
            btn.classList.add('btn-outline-primary');
        } else {
            // Seleccionar
            numerosSeleccionados.push(numero);
            btn.classList.remove('btn-outline-primary');
            btn.classList.add('btn-success');
        }

        actualizarResumen();
    }

    /**
     * Actualizar resumen de selección
     */
    function actualizarResumen() {
        const listaNumeros = document.getElementById('listaNumeros');
        const totalPagar = document.getElementById('totalPagar');
        const btnVender = document.getElementById('btnVender');

        if (numerosSeleccionados.length > 0) {
            // Ordenar números
            numerosSeleccionados.sort((a, b) => a - b);

            // Mostrar números seleccionados
            const numerosFormateados = numerosSeleccionados.map(n =>
                '<span class="badge bg-success me-1">' + String(n).padStart(2, '0') + '</span>'
            ).join('');
            listaNumeros.innerHTML = numerosFormateados + ' (' + numerosSeleccionados.length + ' números)';

            // Calcular total
            const total = numerosSeleccionados.length * valorNumero;
            totalPagar.textContent = formatMoney(total);

            // Habilitar botón
            btnVender.disabled = false;

            // Limpiar inputs anteriores
            document.querySelectorAll('input[name="numeros[]"]').forEach(input => input.remove());

            // Agregar inputs hidden con los números seleccionados
            const form = document.getElementById('formVenta');
            numerosSeleccionados.forEach(numero => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'numeros[]';
                input.value = numero;
                form.appendChild(input);
            });
        } else {
            listaNumeros.innerHTML = '<span class="text-muted">Ninguno</span>';
            totalPagar.textContent = formatMoney(0);
            btnVender.disabled = true;
        }
    }

    /**
     * Formatear número como moneda
     */
    function formatMoney(amount) {
        return '$' + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    /**
     * Seleccionar automáticamente los primeros N números disponibles
     */
    function autoSeleccionar() {
        const input = document.getElementById('inputCantidad');
        const cantidad = parseInt(input ? input.value : 0) || 0;

        if (cantidad <= 0) {
            alert('Ingrese una cantidad válida (mayor a 0)');
            return;
        }

        // Deseleccionar cualquier selección previa
        document.querySelectorAll('.numero-btn.btn-success').forEach(btn => btn.click());

        let seleccionados = 0;
        const botones = Array.from(document.querySelectorAll('.numero-btn'));
        for (let i = 0; i < botones.length && seleccionados < cantidad; i++) {
            const btn = botones[i];
            if (btn.disabled) continue;
            if (!btn.classList.contains('btn-success')) {
                btn.click();
                seleccionados++;
            }
        }

        if (seleccionados < cantidad) {
            alert('Sólo se pudieron seleccionar ' + seleccionados + ' número(s). No hay suficientes disponibles.');
        }
    }

    // Validar formulario antes de enviar
    document.getElementById('formVenta')?.addEventListener('submit', function(e) {
        const cantidadInput = document.getElementById('inputCantidad');
        const cantidadVal = cantidadInput ? parseInt(cantidadInput.value) || 0 : 0;

        // Permitir envío si hay selección manual o si se indicó cantidad para asignación automática
        const totalSeleccionados = numerosSeleccionados.length;
        if (totalSeleccionados === 0 && cantidadVal === 0) {
            e.preventDefault();
            alert('Debe seleccionar al menos un número o indicar una cantidad a asignar');
            return false;
        }

        const confirmMsg = totalSeleccionados > 0 ?
            ('¿Confirma la venta de ' + totalSeleccionados + ' número(s)?') :
            ('¿Confirma la venta automática de ' + cantidadVal + ' número(s)?');

        if (!confirm(confirmMsg)) {
            e.preventDefault();
            return false;
        }
    });

    /**
     * Mostrar información del cliente seleccionado
     */
    document.getElementById('selectCliente')?.addEventListener('change', function() {
        const infoDiv = document.getElementById('infoCliente');
        const selectedOption = this.options[this.selectedIndex];

        if (this.value) {
            const nombre = selectedOption.text;
            const telefono = selectedOption.getAttribute('data-telefono');
            const email = selectedOption.getAttribute('data-email');

            let infoHTML = '<strong>' + nombre + '</strong>';

            if (telefono) {
                document.getElementById('clienteTelefono').innerHTML =
                    '<i class="bi bi-telephone-fill text-success"></i> Teléfono: <strong>' + telefono + '</strong>';
                document.getElementById('clienteTelefono').style.display = 'block';
            } else {
                document.getElementById('clienteTelefono').style.display = 'none';
            }

            if (email) {
                document.getElementById('clienteEmail').innerHTML =
                    '<i class="bi bi-envelope-fill text-primary"></i> Email: ' + email;
                document.getElementById('clienteEmail').style.display = 'block';
            } else {
                document.getElementById('clienteEmail').style.display = 'none';
            }

            infoDiv.style.display = 'block';
        } else {
            infoDiv.style.display = 'none';
        }
    });

    // Inicializar tooltips de Bootstrap
    document.addEventListener('DOMContentLoaded', function() {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    });

    // Confirmar eliminación de venta
    document.querySelectorAll('.form-eliminar-venta').forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!confirm('¿Confirma eliminar esta venta? Esta acción no se puede deshacer.')) {
                e.preventDefault();
            }
        });
    });

    // Confirmar cambio de estado de pago
    document.querySelectorAll('form').forEach(function(form) {
        if (form.querySelector('input[name="toggle_pagado"]')) {
            form.addEventListener('submit', function(e) {
                var pagadoInput = form.querySelector('input[name="pagado"]');
                var nuevo = pagadoInput && pagadoInput.value == '1';
                var msg = nuevo ? 'Marcar como PAGADO?' : 'Marcar como PENDIENTE?';
                if (!confirm(msg)) {
                    e.preventDefault();
                }
            });
        }
    });
</script>

<?php
cerrar_db($conn);
include('../../includes/footer.php');
?>