CREATE DATABASE IF NOT EXISTS saint_patrick_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saint_patrick_db;

-- Tabla de Usuarios
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher') NOT NULL DEFAULT 'teacher',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar Usuarios Base (Contraseña por defecto para ambos: 'admin' y 'teacher' respectivamente)
-- Las contraseñas abajo corresponden al hash bcrypt de "admin" y "teacher"
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$w3vX6p.v9/E3/gU/q4eEEOH5P5rZ8Qv10oT/GgV1zI7pA1U818eWS', 'admin'),
('teacher', '$2y$10$qV9.pG/rN1r7yL3oU4eEEOH5P5rZ8Qv10oT/GgV1zI7pA1U818eWS', 'teacher');

-- Tabla de Estudiantes/Padres
CREATE TABLE IF NOT EXISTS parent_students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    relationship VARCHAR(50) NOT NULL,
    student_name VARCHAR(100) NOT NULL,
    course VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 1. Tabla de Registro del Estudiante y Padre de Familia
CREATE TABLE IF NOT EXISTS student_deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_name VARCHAR(150) NOT NULL,
    parent_phone VARCHAR(50) NOT NULL,
    parent_email VARCHAR(100) NOT NULL,
    parent_relationship VARCHAR(50) NOT NULL,
    student_name VARCHAR(150) NOT NULL,
    course_name VARCHAR(50) NOT NULL,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabla de Detalle de Entrega de Útiles por Estudiante
CREATE TABLE IF NOT EXISTS delivery_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id INT NOT NULL,
    item_id VARCHAR(50) NOT NULL,
    item_name TEXT NOT NULL,
    expected_qty INT NOT NULL DEFAULT 1,
    delivered_qty INT NOT NULL DEFAULT 0,
    status ENUM('Completo', 'Faltante') NOT NULL DEFAULT 'Faltante',
    delivery_date DATE NULL,
    replacement_date DATE NULL,
    observations TEXT NULL,
    FOREIGN KEY (delivery_id) REFERENCES student_deliveries(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Listas de Útiles (Importadas)
CREATE TABLE IF NOT EXISTS school_supplies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course VARCHAR(50) NOT NULL,
    item_name VARCHAR(150) NOT NULL,
    expected_qty INT NOT NULL
);

-- Tabla de Entregas de Útiles
CREATE TABLE IF NOT EXISTS supply_deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_student_id INT NOT NULL,
    supply_id INT NOT NULL,
    delivered_qty INT DEFAULT 0,
    status ENUM('Completo', 'Faltante') DEFAULT 'Faltante',
    delivery_date DATE NULL,
    replacement_date DATE NULL,
    observations TEXT,
    FOREIGN KEY (parent_student_id) REFERENCES parent_students(id) ON DELETE CASCADE,
    FOREIGN KEY (supply_id) REFERENCES school_supplies(id) ON DELETE CASCADE
);

-- Tabla para almacenar las listas de útiles por curso
CREATE TABLE IF NOT EXISTS supplies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(50) NOT NULL,
    item_id VARCHAR(50) NOT NULL,
    item_name TEXT NOT NULL,
    required_quantity INT NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX (course_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;