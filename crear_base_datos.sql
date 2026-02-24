-- Crear la base de datos
CREATE DATABASE IF NOT EXISTS bingo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bingo;

-- Tabla de roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP 
) ENGINE=InnoDB;

-- Tabla de usuarios (Administradores y Vendedores)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    contrasena VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    email VARCHAR(100),
    telefono VARCHAR(20),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_nombre_usuario (nombre_usuario),
    INDEX idx_rol (rol_id)
) ENGINE=InnoDB;

-- Tabla de clientes (Compradores de rifas)
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    cedula VARCHAR(20) UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    email VARCHAR(100),
    direccion TEXT,
    ciudad VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_nombre (nombre),
    INDEX idx_cedula (cedula),
    INDEX idx_telefono (telefono)
) ENGINE=InnoDB;

-- Tabla de rifas
CREATE TABLE tablas_rifas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    fecha_desde DATE NOT NULL,
    fecha_hasta DATE NOT NULL,
    valor_numero DECIMAL(10,2) NOT NULL,
    cantidad_numeros INT NOT NULL,
    estado ENUM('activa', 'finalizada', 'cancelada') DEFAULT 'activa',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado),
    INDEX idx_fechas (fecha_desde, fecha_hasta)
) ENGINE=InnoDB;

-- Tabla de premios
CREATE TABLE premios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    valor DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de números vendidos
CREATE TABLE tablas_numeros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tabla_rifa_id INT NOT NULL,
    cliente_id INT NOT NULL,
    numero INT NOT NULL,
    fecha_compra TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pagado BOOLEAN DEFAULT FALSE,
    monto_pagado DECIMAL(10,2),
    FOREIGN KEY (tabla_rifa_id) REFERENCES tablas_rifas(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    UNIQUE KEY unique_numero_rifa (tabla_rifa_id, numero),
    INDEX idx_rifa (tabla_rifa_id),
    INDEX idx_cliente (cliente_id),
    INDEX idx_numero (numero)
) ENGINE=InnoDB;

-- Tabla de premios asignados (ganadores)
CREATE TABLE tablas_premios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tabla_rifa_id INT NOT NULL,
    premio_id INT NOT NULL,
    cliente_id INT,
    numero_ganador INT,
    fecha_sorteo TIMESTAMP NULL,
    entregado BOOLEAN DEFAULT FALSE,
    fecha_entrega TIMESTAMP NULL,
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tabla_rifa_id) REFERENCES tablas_rifas(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (premio_id) REFERENCES premios(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_rifa (tabla_rifa_id),
    INDEX idx_premio (premio_id),
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB;

-- Insertar roles por defecto
INSERT INTO roles (nombre, descripcion) VALUES
('Administrador', 'Acceso total al sistema'),
('Vendedor', 'Puede vender números de rifas');

-- Insertar usuario administrador por defecto (contraseña: admin123)
-- IMPORTANTE: Cambiar esta contraseña después de la instalación
INSERT INTO usuarios (nombre, nombre_usuario, contrasena, rol_id, email) VALUES
('Administrador', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'admin@rifa.com');

-- Insertar algunos clientes de ejemplo
INSERT INTO clientes (nombre, cedula, telefono, email, ciudad) VALUES
('Juan Pérez', '0912345678', '0999999999', 'juan@example.com', 'Guayaquil'),
('María González', '0923456789', '0988888888', 'maria@example.com', 'Quito'),
('Pedro Rodríguez', '0934567890', '0977777777', 'pedro@example.com', 'Cuenca');

-- Crear vistas útiles
CREATE VIEW vista_numeros_vendidos AS
SELECT
    tn.id,
    tr.nombre AS rifa,
    tn.numero,
    c.nombre AS comprador,
    c.telefono,
    c.cedula,
    tn.fecha_compra,
    tn.pagado,
    tn.monto_pagado,
    tr.valor_numero
FROM tablas_numeros tn
JOIN tablas_rifas tr ON tn.tabla_rifa_id = tr.id
JOIN clientes c ON tn.cliente_id = c.id;

CREATE VIEW vista_ganadores AS
SELECT
    tp.id,
    tr.nombre AS rifa,
    p.nombre AS premio,
    p.valor AS valor_premio,
    c.nombre AS ganador,
    c.telefono,
    c.cedula,
    tp.numero_ganador,
    tp.fecha_sorteo,
    tp.entregado,
    tp.fecha_entrega
FROM tablas_premios tp
JOIN tablas_rifas tr ON tp.tabla_rifa_id = tr.id
JOIN premios p ON tp.premio_id = p.id
LEFT JOIN clientes c ON tp.cliente_id = c.id;

-- Mostrar resumen de tablas creadas
SELECT 'Base de datos creada exitosamente' AS mensaje;
SHOW TABLES;