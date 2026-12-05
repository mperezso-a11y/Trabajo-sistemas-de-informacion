<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['usuario_id'])) {
    header("Location: productos.php");
    exit();
}

require_once 'conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave = trim($_POST['clave'] ?? '');

    if (empty($correo) || empty($clave)) {
        $error = 'Por favor complete todos los campos.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingrese un formato de correo electronico valido.';
    } else {
        try {
            $pdo = Conexion::obtenerConexion();
            $stmt = $pdo->prepare("SELECT id, nombre, correo, clave, estado FROM usuarios WHERE correo = :correo LIMIT 1");
            $stmt->execute([':correo' => $correo]);
            $usuario = $stmt->fetch();

            if ($usuario && (int)$usuario['estado'] === 1 && password_verify($clave, $usuario['clave'])) {
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_correo'] = $usuario['correo'];

                header("Location: productos.php");
                exit();
            } else {
                $error = 'Credenciales invalidas o usuario inactivo.';
            }
        } catch (Exception $e) {
            error_log("Error Login: " . $e->getMessage());
            $error = 'Ocurrio un problema al procesar la solicitud.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Iniciar Sesion</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="estilos.css" rel="stylesheet">
</head>
<body class="ts-login-bg">
    <div class="container d-flex justify-content-center align-items-center vh-100">
        <div class="card ts-login-card p-4 p-md-5 bg-white" style="width: 100%; max-width: 420px;">
            <div class="text-center mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-3 p-3 mb-3">
                    <i class="bi bi-cpu-fill fs-2"></i>
                </div>
                <h3 class="fw-bold mb-1">TecnoStock</h3>
                <p class="text-muted small">Acceso al panel de inventario</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" id="formLogin" novalidate>
                <div class="mb-3">
                    <label for="correo" class="form-label fw-semibold small">Correo Electronico</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                        <input type="email" class="form-control" id="correo" name="correo" required placeholder="admin@tecnostock.com">
                        <div class="invalid-feedback">Ingrese un correo valido.</div>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="clave" class="form-label fw-semibold small">Contrasena</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                        <input type="password" class="form-control" id="clave" name="clave" required minlength="6" placeholder="••••••••">
                        <div class="invalid-feedback">La contrasena es requerida.</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2">
                    Ingresar al Sistema <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('formLogin').addEventListener('submit', function(event) {
            if (!this.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            this.classList.add('was-validated');
        });
    </script>
</body>
</html>