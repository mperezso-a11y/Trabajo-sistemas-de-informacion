<?php
require_once 'conexion.php';
require_once 'header.php';

$pdo = Conexion::obtenerConexion();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_producto = (int)($_POST['id_producto'] ?? 0);
    $tipo = trim($_POST['tipo'] ?? '');
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $observacion = trim($_POST['observacion'] ?? '');
    $id_usuario = (int)$_SESSION['usuario_id'];

    if ($id_producto <= 0 || !in_array($tipo, ['ENTRADA', 'SALIDA']) || $cantidad <= 0) {
        $mensaje = 'Datos de movimiento invalidos. Verifique los valores e intente nuevamente.';
        $tipo_mensaje = 'danger';
    } else {
        try {
            // Inicio de Transaccion ACID
            $pdo->beginTransaction();

            // Bloqueo pesimista para consistencia de datos
            $stmt_prod = $pdo->prepare("SELECT id, nombre, stock_actual, estado FROM productos WHERE id = :id FOR UPDATE");
            $stmt_prod->execute([':id' => $id_producto]);
            $producto = $stmt_prod->fetch();

            if (!$producto || (int)$producto['estado'] !== 1) {
                throw new Exception("El producto seleccionado no existe o esta inactivo.");
            }

            $stock_actual = (int)$producto['stock_actual'];

            // Regla de Negocio: Validacion de Quiebre de Stock
            if ($tipo === 'SALIDA' && $cantidad > $stock_actual) {
                throw new Exception("Quiebre de Stock Evitado: El stock disponible ({$stock_actual}) es menor a la cantidad solicitada ({$cantidad}). Operacion cancelada.");
            }

            $nuevo_stock = ($tipo === 'ENTRADA') ? ($stock_actual + $cantidad) : ($stock_actual - $cantidad);

            $stmt_upd = $pdo->prepare("UPDATE productos SET stock_actual = :nuevo_stock WHERE id = :id");
            $stmt_upd->execute([':nuevo_stock' => $nuevo_stock, ':id' => $id_producto]);

            $stmt_ins = $pdo->prepare("INSERT INTO movimientos (fecha_hora, tipo, cantidad, observacion, id_producto, id_usuario) VALUES (NOW(), :tipo, :cantidad, :observacion, :id_producto, :id_usuario)");
            $stmt_ins->execute([
                ':tipo' => $tipo,
                ':cantidad' => $cantidad,
                ':observacion' => $observacion,
                ':id_producto' => $id_producto,
                ':id_usuario' => $id_usuario
            ]);

            $pdo->commit();

            $mensaje = "Movimiento registrado. Nuevo stock de " . htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') . ": " . $nuevo_stock . " unidades.";
            $tipo_mensaje = "success";

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Error Movimiento: " . $e->getMessage());
            $mensaje = $e->getMessage();
            $tipo_mensaje = "danger";
        }
    }
}

$stmt_prods = $pdo->query("SELECT id, codigo, nombre, stock_actual FROM productos WHERE estado = 1 ORDER BY nombre ASC");
$lista_productos = $stmt_prods->fetchAll();

$sql_movs = "SELECT m.*, p.nombre AS producto_nombre, p.codigo AS producto_codigo, u.nombre AS usuario_nombre
             FROM movimientos m
             INNER JOIN productos p ON m.id_producto = p.id
             INNER JOIN usuarios u ON m.id_usuario = u.id
             ORDER BY m.id DESC LIMIT 50";
$stmt_movs = $pdo->query($sql_movs);
$movimientos = $stmt_movs->fetchAll();
?>

<h2>Gestion de Movimientos de Inventario</h2>

<?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card mb-4 shadow-sm">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0">Registrar Nuevo Movimiento</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="movimientos.php" id="formMovimiento" novalidate>
            <div class="row g-3">
                <div class="col-md-5">
                    <label for="id_producto" class="form-label">Producto *</label>
                    <select class="form-select" id="id_producto" name="id_producto" required>
                        <option value="">Seleccione un producto...</option>
                        <?php foreach ($lista_productos as $lp): ?>
                            <option value="<?= $lp['id'] ?>">
                                [<?= htmlspecialchars($lp['codigo'], ENT_QUOTES, 'UTF-8') ?>] <?= htmlspecialchars($lp['nombre'], ENT_QUOTES, 'UTF-8') ?> (Stock: <?= $lp['stock_actual'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Seleccione un producto.</div>
                </div>

                <div class="col-md-3">
                    <label for="tipo" class="form-label">Tipo Movimiento *</label>
                    <select class="form-select" id="tipo" name="tipo" required>
                        <option value="">Seleccione...</option>
                        <option value="ENTRADA">ENTRADA (+)</option>
                        <option value="SALIDA">SALIDA (-)</option>
                    </select>
                    <div class="invalid-feedback">Seleccione el tipo de movimiento.</div>
                </div>

                <div class="col-md-4">
                    <label for="cantidad" class="form-label">Cantidad *</label>
                    <input type="number" min="1" class="form-control" id="cantidad" name="cantidad" required placeholder="Ej. 5">
                    <div class="invalid-feedback">La cantidad debe ser mayor a 0.</div>
                </div>

                <div class="col-md-12">
                    <label for="observacion" class="form-label">Observacion / Justificacion</label>
                    <input type="text" class="form-control" id="observacion" name="observacion" placeholder="Ej. Ingreso por orden de compra #120">
                </div>
            </div>

            <div class="mt-3 text-end">
                <button type="submit" class="btn btn-success">Registrar Movimiento</button>
            </div>
        </form>
    </div>
</div>

<h3>Historial Reciente</h3>
<div class="table-responsive">
    <table class="table table-striped table-bordered align-middle">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Fecha y Hora</th>
                <th>Producto</th>
                <th>Tipo</th>
                <th>Cantidad</th>
                <th>Usuario</th>
                <th>Observacion</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($movimientos) === 0): ?>
                <tr>
                    <td colspan="7" class="text-center py-3">No hay movimientos registrados.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($movimientos as $m): ?>
                    <tr>
                        <td><?= (int)$m['id'] ?></td>
                        <td><?= htmlspecialchars($m['fecha_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>[<?= htmlspecialchars($m['producto_codigo'], ENT_QUOTES, 'UTF-8') ?>] <?= htmlspecialchars($m['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <?php if ($m['tipo'] === 'ENTRADA'): ?>
                                <span class="badge bg-success">ENTRADA</span>
                            <?php else: ?>
                                <span class="badge bg-danger">SALIDA</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= (int)$m['cantidad'] ?></strong></td>
                        <td><?= htmlspecialchars($m['usuario_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($m['observacion'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<script>
    document.getElementById('formMovimiento').addEventListener('submit', function(event) {
        if (!this.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        this.classList.add('was-validated');
    });
</script>

<?php require_once 'footer.php'; ?>