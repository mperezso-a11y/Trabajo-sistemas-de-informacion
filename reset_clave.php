<?php
require_once 'conexion.php';

try {
    $clave_nueva = 'admin123';
    $hash = password_hash($clave_nueva, PASSWORD_BCRYPT);
    
    $pdo = Conexion::obtenerConexion();
    $stmt = $pdo->prepare("UPDATE usuarios SET clave = :clave WHERE correo = 'admin@tecnostock.com'");
    $stmt->execute([':clave' => $hash]);
    
    echo "Contrasena actualizada con exito para admin@tecnostock.com";
} catch (Exception $e) {
    echo "Error al actualizar: " . $e->getMessage();
}
?>