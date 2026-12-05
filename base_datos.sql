CREATE DATABASE IF NOT EXISTS tecnostock DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tecnostock;

DROP TABLE IF EXISTS movimientos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    clave VARCHAR(255) NOT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    estado TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    precio DECIMAL(10, 2) NOT NULL CHECK (precio >= 0),
    stock_actual INT NOT NULL DEFAULT 0 CHECK (stock_actual >= 0),
    stock_minimo INT NOT NULL DEFAULT 0 CHECK (stock_minimo >= 0),
    estado TINYINT(1) NOT NULL DEFAULT 1,
    id_categoria INT NOT NULL,
    CONSTRAINT fk_productos_categorias FOREIGN KEY (id_categoria) 
        REFERENCES categorias (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo ENUM('ENTRADA', 'SALIDA') NOT NULL,
    cantidad INT NOT NULL CHECK (cantidad > 0),
    observacion TEXT NULL,
    id_producto INT NOT NULL,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_movimientos_productos FOREIGN KEY (id_producto) 
        REFERENCES productos (id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_movimientos_usuarios FOREIGN KEY (id_usuario) 
        REFERENCES usuarios (id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos Semilla
-- Usuario inicial: admin@tecnostock.com / clave: admin123
INSERT INTO usuarios (nombre, correo, clave, estado) VALUES
('Administrador', 'admin@tecnostock.com', '$2y$10$42.Z07qK6H075eUvhC6Q3.O/1uG/gW5t71Y4u.xP379uO4sK0C2m.', 1);

INSERT INTO categorias (nombre, descripcion, estado) VALUES
('Laptops', 'Computadores portatiles y ultrabooks', 1),
('Accesorios', 'Perifericos, teclados, mouses y cables', 1),
('Almacenamiento', 'Discos duros HDD, SSD y memorias flash', 1);

INSERT INTO productos (codigo, nombre, descripcion, precio, stock_actual, stock_minimo, estado, id_categoria) VALUES
('PROD-001', 'Laptop HP ProBook 440', 'Procesador Intel i5, 16GB RAM, 512GB SSD', 750.00, 10, 3, 1, 1),
('PROD-002', 'Mouse Inalambrico Logitech', 'Mouse optico ergonomico 2.4GHz', 25.50, 2, 5, 1, 2),
('PROD-003', 'Disco Solido Kingston 1TB', 'SSD NVMe M.2 PCIe 4.0', 85.00, 15, 4, 1, 3);