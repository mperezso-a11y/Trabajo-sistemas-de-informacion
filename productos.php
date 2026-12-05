<?php
require_once 'conexion.php';
require_once 'header.php';

$pdo = Conexion::obtenerConexion();
$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_estado'])) {
    $id_prod = (int)($_POST['id_producto'] ?? 0);
    $nuevo_estado = (int)($_POST['nuevo_estado'] ?? 0);

    if ($id_prod > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE productos SET estado = :estado WHERE id = :id");
            $stmt->execute([':estado' => $nuevo_estado, ':id' => $id_prod]);
            $mensaje = 'Estado del producto actualizado correctamente.';
            $tipo_mensaje = 'success';
        } catch (Exception $e) {
            error_log("Error estado producto: " . $e->getMessage());
            $mensaje = 'No se pudo cambiar el estado del producto.';
            $tipo_mensaje = 'danger';
        }
    }
}

$buscar = trim($_GET['buscar'] ?? '');
$sql = "SELECT p.*, c.nombre AS categoria 
        FROM productos p 
        INNER JOIN categorias c ON p.id_categoria = c.id 
        WHERE 1=1";
$params = [];

if (!empty($buscar)) {
    $sql .= " AND (p.codigo LIKE :buscar_cod OR p.nombre LIKE :buscar_nom)";
    $params[':buscar_cod'] = '%' . $buscar . '%';
    $params[':buscar_nom'] = '%' . $buscar . '%';
}

$sql .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll();
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-0">Inventario de Productos</h2>
        <p class="text-muted small mb-0">Gestion de catalogo, precios y niveles criticos de stock</p>
    </div>
    <a href="producto_form.php" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nuevo Producto
    </a>
</div>

<?php if (!empty($mensaje)): ?>
    <div class="alert alert-<?= $tipo_mensaje ?> alert-dismissible fade show shadow-sm" role="alert">
        <?= htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="ts-card p-3 mb-4">
    <form method="GET" action="productos.php" class="row g-2 align-items-center">
        <div class="col-md-10">
            <div class="input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="buscar" class="form-control border-start-0 ps-0" placeholder="Buscar por codigo o nombre de producto..." value="<?= htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100">Filtrar</button>
        </div>
    </form>
</div>

<div class="ts-table-wrapper">
    <div class="table-responsive">
        <table class="table ts-table align-middle">
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th>Precio</th>
                    <th>Stock Actual</th>
                    <th>Minimo</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($productos) === 0): ?>
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                            No se encontraron productos registrados.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($productos as $p): ?>
                        <?php 
                            $quiebre_stock = ((int)$p['stock_actual'] < (int)$p['stock_minimo']);
                            $activo = ((int)$p['estado'] === 1);
                        ?>
                        <tr class="<?= !$activo ? 'opacity-50' : '' ?>">
                            <td><span class="ts-code"><?= htmlspecialchars($p['codigo'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="fw-semibold"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="text-muted small"><?= htmlspecialchars($p['categoria'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td class="fw-semibold">$<?= number_format($p['precio'], 2) ?></td>
                            <td>
                                <span class="fw-bold <?= $quiebre_stock ? 'text-danger' : 'text-dark' ?>">
                                    <?= (int)$p['stock_actual'] ?> uds.
                                </span>
                                <?php if ($quiebre_stock): ?>
                                    <span class="badge-soft-danger ms-1 small">
                                        <i class="bi bi-exclamation-circle-fill me-1"></i>Stock Bajo
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= (int)$p['stock_minimo'] ?></td>
                            <td>
                                <?php if ($activo): ?>
                                    <span class="badge-soft-success small">Activo</span>
                                <?php else: ?>
                                    <span class="badge-soft-secondary small">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="producto_form.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                                <form method="POST" action="productos.php" class="d-inline" onsubmit="return confirm('¿Confirmar cambio de estado del producto?');">
                                    <input type="hidden" name="accion_estado" value="1">
                                    <input type="hidden" name="id_producto" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="nuevo_estado" value="<?= $activo ? 0 : 1 ?>">
                                    <button type="submit" class="btn btn-sm <?= $activo ? 'btn-outline-danger' : 'btn-outline-success' ?>" title="<?= $activo ? 'Desactivar' : 'Activar' ?>">
                                        <i class="bi <?= $activo ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>