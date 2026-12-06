# El video del trabajo está en: https://youtu.be/8-zPxIQxtH4

# TecnoStock - MVP Sistema de Inventario

Aplicación web para gestionar productos, categorías y movimientos de inventario (entradas y salidas) con control de stock y alertas de reposición.

## Tecnologías utilizadas
- **Backend:** PHP 8 con PDO (consultas preparadas y transacciones)
- **Base de datos:** MySQL
- **Frontend:** HTML5, CSS (Bootstrap 5 y estilos propios), JavaScript vainilla

## Instalación local (XAMPP)
1. Inicia **Apache** y **MySQL** desde el panel de control de XAMPP.
2. Copia la carpeta del proyecto dentro de `htdocs` (por ejemplo, `C:\xampp\htdocs\tecnostock\`).
3. Abre `http://localhost/phpmyadmin/`, crea o importa el archivo `base_datos.sql` para generar las tablas y los datos iniciales.
4. Accede desde el navegador a `http://localhost/tecnostock/login.php`.

## Credenciales iniciales
- **Correo:** `admin@tecnostock.com`
- **Contraseña:** `admin123`

## Reglas de negocio y seguridad principales
- Autenticación de sesión y control de acceso a las vistas internas.
- Validación de datos en formulario (HTML5/JS) y revalidación en servidor (PHP).
- Consultas preparadas con marcadores de parámetros y manejo de excepciones con `try/catch`.
- Transacciones en el registro de movimientos (`ENTRADA` / `SALIDA`), bloqueo de fila, actualización automática de stock e impedimento de quiebre de stock.
- Borrado lógico mediante estado (`activo`/`inactivo`) e indicador visual cuando el stock actual está bajo el stock mínimo.
