-- ============================================================
-- Base de Datos: saint_patrick_school
-- Gestor: MySQL / MariaDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS `saint_patrick_school` 
  DEFAULT CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `saint_patrick_school`;

-- 1. Tabla de Roles
CREATE TABLE IF NOT EXISTS `roles` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(50) NOT NULL UNIQUE,
    `descripcion` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabla de Usuarios
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `rol_id` INT NOT NULL,
    `nombre_completo` VARCHAR(150) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_usuarios_roles` FOREIGN KEY (`rol_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Tabla de Cursos
CREATE TABLE IF NOT EXISTS `cursos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(50) NOT NULL UNIQUE, -- Ej: 'Inicial I', 'Primero EGB', 'Tercero BGU'
    `orden` INT DEFAULT 0
) ENGINE=InnoDB;

-- 4. Tabla de Padres / Representantes
CREATE TABLE IF NOT EXISTS `padres` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre_completo` VARCHAR(150) NOT NULL,
    `telefono` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `parentesco` VARCHAR(50) NOT NULL, -- Ej: Padre, Madre, Tutor
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. Tabla de Estudiantes
CREATE TABLE IF NOT EXISTS `estudiantes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `padre_id` INT NOT NULL,
    `curso_id` INT NOT NULL,
    `nombre_completo` VARCHAR(150) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_estudiantes_padres` FOREIGN KEY (`padre_id`) REFERENCES `padres`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_estudiantes_cursos` FOREIGN KEY (`curso_id`) REFERENCES `cursos`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Catálogo General de Útiles / Materiales
CREATE TABLE IF NOT EXISTS `items_catalogo` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre_item` VARCHAR(150) NOT NULL,
    `descripcion` TEXT NULL
) ENGINE=InnoDB;

-- 7. Plantilla de Listas Escolares por Curso (Items esperados)
CREATE TABLE IF NOT EXISTS `listas_curso` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `curso_id` INT NOT NULL,
    `item_id` INT NOT NULL,
    `cantidad_esperada` INT NOT NULL DEFAULT 1,
    CONSTRAINT `fk_listas_curso_curso` FOREIGN KEY (`curso_id`) REFERENCES `cursos`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_listas_curso_item` FOREIGN KEY (`item_id`) REFERENCES `items_catalogo`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `uq_curso_item` UNIQUE (`curso_id`, `item_id`)
) ENGINE=InnoDB;

-- 8. Encabezado de Recepción de Lista de Utiles por Estudiante
CREATE TABLE IF NOT EXISTS `recepcion_listas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `estudiante_id` INT NOT NULL,
    `usuario_recepciona_id` INT NOT NULL, -- Usuario (Admin o Teacher) que registró/recibió
    `fecha_recepcion` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `estado_general` ENUM('Completo', 'Incompleto', 'Pendiente') DEFAULT 'Pendiente',
    CONSTRAINT `fk_recepcion_estudiante` FOREIGN KEY (`estudiante_id`) REFERENCES `estudiantes`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_recepcion_usuario` FOREIGN KEY (`usuario_recepciona_id`) REFERENCES `usuarios`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. Detalle de Recepción de Útiles
CREATE TABLE IF NOT EXISTS `detalle_recepcion` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `recepcion_id` INT NOT NULL,
    `item_id` INT NOT NULL,
    `cantidad_esperada` INT NOT NULL,
    `cantidad_entregada` INT NOT NULL DEFAULT 0,
    `estado` ENUM('Completo', 'Faltante') NOT NULL DEFAULT 'Faltante',
    `fecha_entregada` DATETIME NULL,
    `fecha_reposicion` DATE NULL,
    `observaciones` TEXT NULL,
    CONSTRAINT `fk_detalle_recepcion` FOREIGN KEY (`recepcion_id`) REFERENCES `recepcion_listas`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_detalle_item` FOREIGN KEY (`item_id`) REFERENCES `items_catalogo`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Inserción de Roles
INSERT INTO `roles` (`id`, `nombre`, `descripcion`) VALUES
(1, 'admin', 'Administrador del sistema con acceso total'),
(2, 'teacher', 'Docente o personal con permisos de recepción y gestión de listas');

-- Cursos Predeterminados
INSERT INTO `cursos` (`nombre`, `orden`) VALUES
('Inicial I', 1),
('Inicial II', 2),
('Primero EGB', 3),
('Segundo EGB', 4),
('Tercero EGB', 5),
('Cuarto EGB', 6),
('Quinto EGB', 7),
('Sexto EGB', 8),
('Séptimo EGB', 9),
('Octavo EGB', 10),
('Noveno EGB', 11),
('Décimo EGB', 12),
('Primero BGU', 13),
('Segundo BGU', 14),
('Tercero BGU', 15);

-- Usuarios de Prueba Predeterminados (Password por defecto: admin123 / teacher123)
-- NOTA: Los hashes corresponden al algoritmo BCRYPT seguro de PHP.
INSERT INTO `usuarios` (`rol_id`, `nombre_completo`, `email`, `password_hash`) VALUES
(1, 'Administrador General', 'admin@saintpatrick.edu.ec', '$2y$10$DMwPQ.hpfrU4IHMjS1PUie0DKSdZnvav70BrqVijY4vndcXeMachC'),
(2, 'Profesor Guía', 'teacher@saintpatrick.edu.ec', '$2y$10$/9DjUE.MetaBtpQdPxzSuuunKzPjqGDfljajQ8aGyxE7HGraSCo.u');