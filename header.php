<?php
require_once 'auth.php';
verificarSesion();
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TecnoStock - Sistema de Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="estilos.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark ts-navbar mb-4 shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="productos.php">
                <span class="brand-badge"><i class="bi bi-cpu-fill"></i></span>
                TecnoStock
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto ms-lg-4 gap-1">
                    <li class="nav-item">
                        <a class="nav-link <?= ($pagina_actual === 'productos.php' || $pagina_actual === 'producto_form.php') ? 'active' : '' ?>" href="productos.php">
                            <i class="bi bi-box-seam me-1"></i> Productos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($pagina_actual === 'movimientos.php') ? 'active' : '' ?>" href="movimientos.php">
                            <i class="bi bi-arrow-left-right me-1"></i> Movimientos
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                    <span class="text-light small">
                        <i class="bi bi-person-circle text-info me-1"></i>
                        <strong><?= htmlspecialchars($_SESSION['usuario_nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                    </span>
                    <a class="btn btn-outline-light btn-sm" href="logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i> Salir
                    </a>
                </div>
            </div>
        </div>
    </nav>
    <div class="container flex-grow-1">