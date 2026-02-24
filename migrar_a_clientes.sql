-- ============================================
-- SCRIPT DE MIGRACIÓN: Crear tabla de clientes
-- ============================================
-- Este script crea la nueva tabla de clientes y migra los datos existentes

USE bingo;

-- Paso 1: Crear la tabla de clientes
CREATE TABLE IF NOT EXISTS clientes (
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

-- Paso 2: Migrar datos de usuarios con rol "Cliente" a la tabla clientes
INSERT INTO clientes (id, nombre, telefono, email, activo, created_at)
SELECT u.id, u.nombre, u.telefono, u.email, u.activo, u.created_at
FROM usuarios u
INNER JOIN roles r ON u.rol_id = r.id
WHERE r.nombre = 'Cliente'
AND NOT EXISTS (SELECT 1 FROM clientes WHERE clientes.id = u.id);

-- Paso 3: Agregar columna cliente_id a tablas_numeros si no existe
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'bingo' 
    AND TABLE_NAME = 'tablas_numeros' 
    AND COLUMN_NAME = 'cliente_id'
);

-- Si la columna no existe, agregarla
SET @sql = IF(@column_exists = 0,
    'ALTER TABLE tablas_numeros ADD COLUMN cliente_id INT AFTER tabla_rifa_id',
    'SELECT "La columna cliente_id ya existe en tablas_numeros"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 4: Migrar datos de usuario_id a cliente_id en tablas_numeros
UPDATE tablas_numeros 
SET cliente_id = usuario_id 
WHERE cliente_id IS NULL OR cliente_id = 0;

-- Paso 5: Agregar columna cliente_id a tablas_premios si no existe
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'bingo' 
    AND TABLE_NAME = 'tablas_premios' 
    AND COLUMN_NAME = 'cliente_id'
);

SET @sql = IF(@column_exists = 0,
    'ALTER TABLE tablas_premios ADD COLUMN cliente_id INT AFTER numero_ganador',
    'SELECT "La columna cliente_id ya existe en tablas_premios"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 6: Migrar datos en tablas_premios
-- Primero verificar si existe la columna usuario_ganador_id o usuario_id
SET @old_column = (
    SELECT COLUMN_NAME
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = 'bingo' 
    AND TABLE_NAME = 'tablas_premios' 
    AND COLUMN_NAME IN ('usuario_ganador_id', 'usuario_id')
    LIMIT 1
);

-- Migrar datos según la columna que exista
SET @sql = CASE 
    WHEN @old_column = 'usuario_ganador_id' THEN 
        'UPDATE tablas_premios SET cliente_id = usuario_ganador_id WHERE cliente_id IS NULL OR cliente_id = 0'
    WHEN @old_column = 'usuario_id' THEN 
        'UPDATE tablas_premios SET cliente_id = usuario_id WHERE cliente_id IS NULL OR cliente_id = 0'
    ELSE 
        'SELECT "No hay columna de usuario para migrar en tablas_premios"'
END;

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 7: Agregar índices y claves foráneas
-- Agregar índice a cliente_id en tablas_numeros si no existe
SET @index_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = 'bingo' 
    AND TABLE_NAME = 'tablas_numeros' 
    AND INDEX_NAME = 'idx_cliente_id'
);

SET @sql = IF(@index_exists = 0,
    'ALTER TABLE tablas_numeros ADD INDEX idx_cliente_id (cliente_id)',
    'SELECT "El índice idx_cliente_id ya existe en tablas_numeros"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar índice a cliente_id en tablas_premios si no existe
SET @index_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = 'bingo' 
    AND TABLE_NAME = 'tablas_premios' 
    AND INDEX_NAME = 'idx_cliente_id'
);

SET @sql = IF(@index_exists = 0,
    'ALTER TABLE tablas_premios ADD INDEX idx_cliente_id (cliente_id)',
    'SELECT "El índice idx_cliente_id ya existe en tablas_premios"'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Paso 8: Insertar algunos clientes de ejemplo si la tabla está vacía
INSERT INTO clientes (nombre, cedula, telefono, email, ciudad)
SELECT 'Juan Pérez', '0912345678', '0999999999', 'juan@example.com', 'Guayaquil'
WHERE NOT EXISTS (SELECT 1 FROM clientes WHERE cedula = '0912345678');

INSERT INTO clientes (nombre, cedula, telefono, email, ciudad)
SELECT 'María González', '0923456789', '0988888888', 'maria@example.com', 'Quito'
WHERE NOT EXISTS (SELECT 1 FROM clientes WHERE cedula = '0923456789');

INSERT INTO clientes (nombre, cedula, telefono, email, ciudad)
SELECT 'Pedro Rodríguez', '0934567890', '0977777777', 'pedro@example.com', 'Cuenca'
WHERE NOT EXISTS (SELECT 1 FROM clientes WHERE cedula = '0934567890');

-- Mostrar resumen
SELECT 'Migración completada exitosamente' AS mensaje;
SELECT COUNT(*) AS total_clientes FROM clientes;

