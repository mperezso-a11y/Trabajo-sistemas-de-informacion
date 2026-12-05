<?php
class Conexion {
    private static $host = 'localhost';
    private static $db   = 'tecnostock';
    private static $user = 'root';
    private static $pass = '';
    private static $charset = 'utf8mb4';
    private static $instancia = null;

    public static function obtenerConexion() {
        if (self::$instancia === null) {
            $dsn = "mysql:host=" . self::$host . ";dbname=" . self::$db . ";charset=" . self::$charset;
            $opciones = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instancia = new PDO($dsn, self::$user, self::$pass, $opciones);
            } catch (PDOException $e) {
                error_log("Error de Conexion PDO: " . $e->getMessage());
                die("Error de conexion a la base de datos. Por favor consulte con el administrador.");
            }
        }
        return self::$instancia;
    }
}
?>