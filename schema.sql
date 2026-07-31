CREATE DATABASE IF NOT EXISTS saint_patrick_school CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saint_patrick_school;

-- Tabla de Roles [cite: 1]
DROP TABLE IF EXISTS roles;
CREATE TABLE IF NOT EXISTS roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
);

INSERT IGNORE INTO roles (id, nombre) VALUES (1, 'Admin'), (2, 'Teacher');

-- Tabla de Usuarios [cite: 1]
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rol_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id) ON DELETE CASCADE
);

-- Tabla de Listas de Útiles por Curso (Estructura adaptada al archivo Excel BD_listas_26-27.xlsm)
CREATE TABLE IF NOT EXISTS listas_utiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_item VARCHAR(50) NOT NULL,
    curso VARCHAR(50) NOT NULL,
    articulo VARCHAR(255) NOT NULL,
    cantidad_requerida INT NOT NULL,
    UNIQUE KEY item_curso_unique (id_item, curso)
);

-- Tabla de Entregas (Padres y Estudiantes) [cite: 4]
CREATE TABLE IF NOT EXISTS entregas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    padre_nombre VARCHAR(150) NOT NULL,
    padre_telefono VARCHAR(20) NOT NULL,
    padre_email VARCHAR(100) NOT NULL,
    padre_parentesco VARCHAR(50) NOT NULL,
    estudiante_nombre VARCHAR(150) NOT NULL,
    curso VARCHAR(50) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla Detalle de Entrega de Ítems [cite: 4, 5]
CREATE TABLE IF NOT EXISTS detalle_entregas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    entrega_id INT NOT NULL,
    id_item VARCHAR(50) NULL,
    articulo VARCHAR(255) NOT NULL,
    cantidad_esperada INT NOT NULL,
    cantidad_entregada INT DEFAULT 0,
    estado ENUM('Completo', 'Faltante') DEFAULT 'Faltante',
    fecha_entregada DATE NULL,
    fecha_reposicion DATE NULL,
    observaciones TEXT,
    FOREIGN KEY (entrega_id) REFERENCES entregas(id) ON DELETE CASCADE
);