<?php
require_once 'conexion.php';
require_once 'header.php';

$pdo = Conexion::obtenerConexion();
$error = '';
$id = (int)($_GET['id'] ?? 0);
$es_edicion = ($id > 0);

$codigo = '';
$nombre = '';
$descripcion = '';
$precio = '';
$stock_actual = '0';
$stock_minimo = '0';
$id_categoria = '';

$stmt_cat = $pdo->query("SELECT id, nombre FROM categorias WHERE estado = 1 ORDER BY nombre ASC");
$categorias = $stmt_cat->fetchAll();

if ($es_edicion) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $prod = $stmt->fetch();
    if ($prod) {
        $codigo = $prod['codigo'];
        $nombre = $prod['nombre'];
        $descripcion = $prod['descripcion'];
        $precio = $prod['precio'];
        $stock_actual = $prod['stock_actual'];
        $stock_minimo = $prod['stock_minimo'];
        $id_categoria = $prod['id_categoria'];
    } else {
        header("Location: productos.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = filter_var($_POST['precio'] ?? 0, FILTER_VALIDATE_FLOAT);
    $stock_actual = filter_var($_POST['stock_actual'] ?? 0, FILTER_VALIDATE_INT);
    $stock_minimo = filter_var($_POST['stock_minimo'] ?? 0, FILTER_VALIDATE_INT);
    $id_categoria = (int)($_POST['id_categoria'] ?? 0);

    if (empty($codigo) || empty($nombre) || $id_categoria <= 0) {
        $error = 'Los campos Codigo, Nombre y Categoria son obligatorios.';
    } elseif ($precio === false || $precio < 0) {
        $error = 'El precio debe ser mayor o igual a 0.';
    } elseif ($stock_actual === false || $stock_actual < 0 || $stock_minimo === false || $stock_minimo < 0) {
        $error = 'Los valores de stock deben ser enteros no negativos.';
    } else {
        try {
            if ($es_edicion) {
                $stmt_check = $pdo->prepare("SELECT id FROM productos WHERE codigo = :codigo AND id != :id LIMIT 1");
                $stmt_check->execute([':codigo' => $codigo, ':id' => $id]);
            } else {
                $stmt_check = $pdo->prepare("SELECT id FROM productos WHERE codigo = :codigo LIMIT 1");
                $stmt_check->execute([':codigo' => $codigo]);
            }

            if ($stmt_check->fetch()) {
                $error = 'El codigo ingresado ya existe para otro producto.';
            } else {
                if ($es_edicion) {
                    $sql_upd = "UPDATE productos SET 
                                codigo = :codigo, 
                                nombre = :nombre, 
                                descripcion = :descripcion, 
                                precio = :precio, 
                                stock_actual = :stock_actual, 
                                stock_minimo = :stock_minimo, 
                                id_categoria = :id_categoria 
                                WHERE id = :id";
                    $stmt_upd = $pdo->prepare($sql_upd);
                    $stmt_upd->execute([
                        ':codigo' => $codigo,
                        ':nombre' => $nombre,
                        ':descripcion' => $descripcion,
                        ':precio' => $precio,
                        ':stock_actual' => $stock_actual,
                        ':stock_minimo' => $stock_minimo,
                        ':id_categoria' => $id_categoria,
                        ':id' => $id
                    ]);
                } else {
                    $sql_ins = "INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) 
                                VALUES (:codigo, :nombre, :descripcion, :precio, :stock_actual, :stock_minimo, 1, :id_categoria)";
                    $stmt_ins = $pdo->prepare($sql_ins);
                    $stmt_ins->execute([
                        ':codigo' => $codigo,
                        ':nombre' => $nombre,
                        ':descripcion' => $descripcion,
                        ':precio' => $precio,
                        ':stock_actual' => $stock_actual,
                        ':stock_minimo' => $stock_minimo,
                        ':id_categoria' => $id_categoria
                    ]);
                }
                header("Location: productos.php");
                exit();
            }
        } catch (Exception $e) {
            error_log("Error guardar producto: " . $e->getMessage());
            $error = 'Ocurrio un error al guardar el registro.';
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white">
                <h4 class="mb-0"><?= $es_edicion ? 'Editar Producto' : 'Nuevo Producto' ?></h4>
            </div>
            <div class="card-body">

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST" id="formProducto" novalidate>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="codigo" class="form-label">Codigo Unico *</label>
                            <input type="text" class="form-control" id="codigo" name="codigo" required pattern="[A-Za-z0-9\-_]+" value="<?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="invalid-feedback">Ingrese un codigo valido (letras, numeros, guiones).</div>
                        </div>

                        <div class="col-md-6">
                            <label for="nombre" class="form-label">Nombre del Producto *</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required value="<?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="invalid-feedback">El nombre es obligatorio.</div>
                        </div>

                        <div class="col-md-12">
                            <label for="descripcion" class="form-label">Descripcion</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="2"><?= htmlspecialchars($descripcion, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="col-md-6">
                            <label for="id_categoria" class="form-label">Categoria *</label>
                            <select class="form-select" id="id_categoria" name="id_categoria" required>
                                <option value="">Seleccione una categoria...</option>
                                <?php foreach ($categorias as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= ($id_categoria == $c['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Seleccione una categoria.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="precio" class="form-label">Precio ($) *</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="precio" name="precio" required value="<?= htmlspecialchars((string)$precio, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="invalid-feedback">El precio debe ser mayor o igual a 0.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_actual" class="form-label">Stock Actual *</label>
                            <input type="number" min="0" class="form-control" id="stock_actual" name="stock_actual" required value="<?= htmlspecialchars((string)$stock_actual, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="invalid-feedback">Stock actual invalido.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_minimo" class="form-label">Stock Minimo Alerta *</label>
                            <input type="number" min="0" class="form-control" id="stock_minimo" name="stock_minimo" required value="<?= htmlspecialchars((string)$stock_minimo, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="invalid-feedback">Stock minimo invalido.</div>
                        </div>
                    </div>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="productos.php" class="btn btn-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-primary">Guardar Producto</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<script>
    document.getElementById('formProducto').addEventListener('submit', function(event) {
        if (!this.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
        }
        this.classList.add('was-validated');
    });
</script>

<?php require_once 'footer.php'; ?>