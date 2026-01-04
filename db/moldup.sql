-- Base de datos para MOLDUP Sistema de Gestión de Rollos
CREATE DATABASE IF NOT EXISTS moldup;
USE moldup;

-- Tabla de empleados
CREATE TABLE empleados (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    rol ENUM('produccion', 'calidad') NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    fecha_ingreso DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_rol (rol),
    INDEX idx_activo (activo)
);

-- Tabla de medidas
CREATE TABLE medidas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion VARCHAR(255),
    tipo ENUM('lote', 'rollo', 'ambos') DEFAULT 'ambos',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tipo (tipo)
);

-- Tabla de lotes
CREATE TABLE lotes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero VARCHAR(20) NOT NULL UNIQUE,
    estado ENUM('abierto', 'cerrado') DEFAULT 'abierto',
    fecha_creacion DATE NOT NULL,
    hora_creacion TIME NOT NULL,
    fecha_cierre DATE,
    hora_cierre TIME,
    cantidad_rollos INT NOT NULL,
    cantidad_maxima INT NOT NULL,
    medida_lote_id INT,
    medida_rollo_id INT,
    empleado_produccion_id INT,
    empleado_calidad_id INT,
    observaciones TEXT,
    qr_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (medida_lote_id) REFERENCES medidas(id),
    FOREIGN KEY (medida_rollo_id) REFERENCES medidas(id),
    FOREIGN KEY (empleado_produccion_id) REFERENCES empleados(id),
    FOREIGN KEY (empleado_calidad_id) REFERENCES empleados(id),
    INDEX idx_estado (estado),
    INDEX idx_fecha (fecha_creacion),
    INDEX idx_numero (numero)
);

-- Tabla de rollos
CREATE TABLE rollos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero VARCHAR(20) NOT NULL UNIQUE,
    lote_id INT NOT NULL,
    numero_en_lote INT NOT NULL,
    medida_id INT,
    empleado_produccion_id INT,
    empleado_calidad_id INT,
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    tipo ENUM('normal', 'extra') DEFAULT 'normal',
    es_individual BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lote_id) REFERENCES lotes(id) ON DELETE CASCADE,
    FOREIGN KEY (medida_id) REFERENCES medidas(id),
    FOREIGN KEY (empleado_produccion_id) REFERENCES empleados(id),
    FOREIGN KEY (empleado_calidad_id) REFERENCES empleados(id),
    INDEX idx_lote (lote_id),
    INDEX idx_numero (numero),
    INDEX idx_fecha (fecha)
);

-- Insertar datos iniciales
INSERT INTO empleados (nombre, rol, fecha_ingreso) VALUES
('Juan Pérez', 'produccion', CURDATE()),
('María García', 'produccion', CURDATE()),
('Carlos López', 'calidad', CURDATE()),
('Ana Martínez', 'calidad', CURDATE());

INSERT INTO medidas (nombre, descripcion, tipo) VALUES
('120m', 'Lote completo', 'lote'),
('100m', 'Lote mediano', 'lote'),
('80m', 'Lote pequeño', 'lote'),
('6m', 'Rollo individual', 'rollo'),
('5m', 'Rollo estándar', 'rollo'),
('4m', 'Rollo corto', 'rollo'),
('80B', 'Medida especial 80B', 'ambos'),
('70x70', 'Medida cuadrada', 'ambos');

-- RECLAMOS
CREATE TABLE IF NOT EXISTS reclamos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_tipo ENUM('lote', 'rollo') NOT NULL,
    producto_id INT,
    producto_codigo VARCHAR(50) NOT NULL,

    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    mensaje TEXT NOT NULL,

    respuesta TEXT,
    fecha_creacion DATETIME NOT NULL,
    fecha_respuesta DATETIME,

    estado ENUM(
        'pendiente',
        'en_revision',
        'resuelto',
        'desestimado'
    ) DEFAULT 'pendiente',

    ip_origen VARCHAR(45),
    user_agent VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_producto (producto_codigo),
    INDEX idx_estado (estado),
    INDEX idx_email (email)
);
