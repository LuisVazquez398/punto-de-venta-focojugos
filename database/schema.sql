CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'cajero') DEFAULT 'cajero'
);

CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    precio DECIMAL(10, 2) NOT NULL,
    activo TINYINT(1) DEFAULT 1
);

CREATE TABLE imagenes_item (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_item INT NOT NULL,
    imagen LONGBLOB,
    FOREIGN KEY (id_item) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE existencias (
    id_item INT PRIMARY KEY,
    cantidad INT DEFAULT 0,
    FOREIGN KEY (id_item) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    folio VARCHAR(50) NOT NULL,
    id_usuario INT,
    total DECIMAL(10, 2) NOT NULL,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE ventas_det (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_item INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    importe DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_venta) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (id_item) REFERENCES items(id)
);

CREATE TABLE compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    proveedor VARCHAR(100) DEFAULT 'General',
    id_usuario INT, 
    total DECIMAL(10, 2) DEFAULT 0,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE SET NULL
);

CREATE TABLE compras_det (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_compra INT NOT NULL,
    id_item INT NOT NULL,
    cantidad INT NOT NULL,
    costo_unitario DECIMAL(10, 2) DEFAULT 0,
    FOREIGN KEY (id_compra) REFERENCES compras(id) ON DELETE CASCADE,
    FOREIGN KEY (id_item) REFERENCES items(id)
);

CREATE TABLE devoluciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    motivo TEXT,
    total_devolucion DECIMAL(10, 2),
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_venta) REFERENCES ventas(id)
);

CREATE TABLE devoluciones_det (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_devolucion INT NOT NULL,
    id_item INT NOT NULL,
    cantidad INT NOT NULL,
    importe DECIMAL(10, 2),
    FOREIGN KEY (id_devolucion) REFERENCES devoluciones(id) ON DELETE CASCADE
);

-- Seed de Usuarios Base
INSERT INTO usuarios (nombre, email, password, rol) VALUES 
('Administrador', 'admin@focojugos.com', '$2y$10$tH5/F.aQzJ5d5G5q5.555.5555555555555555555555555555555', 'admin');