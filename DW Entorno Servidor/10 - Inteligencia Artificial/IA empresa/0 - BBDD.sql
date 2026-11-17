/*-Empresa

  -Usuarios (la empresa tiene usuarios)

    -Conversaciones (el usuario tiene conversaciones)

      -Mensajes (las conversaciones tienen mensajes)*/

CREATE DATABASE IF NOT EXISTS empresa_ia;
USE empresa_ia;

CREATE TABLE `empresa` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` TEXT
);

CREATE TABLE `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `usuario` TEXT,
    `contrasena` TEXT,
    `nombre` TEXT,
    `apellidos` TEXT,
    `email` TEXT,
    `id_empresa` INT,
    FOREIGN KEY (`id_empresa`) REFERENCES `empresa`(`id`)
);

CREATE TABLE `conversaciones` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `titulo` TEXT,
    `fecha` TEXT,
    `id_usuario` INT,
    FOREIGN KEY (`id_usuario`) REFERENCES `usuarios`(`id`)
);

CREATE TABLE `mensajes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `mensaje` TEXT,
    `emisor` TEXT,
    `fecha` TEXT,
    `id_conversacion` INT,
    FOREIGN KEY (`id_conversacion`) REFERENCES `conversaciones`(`id`)
);

-- Insertar primer usuario manual.

INSERT INTO `usuarios` (`usuario`, `contrasena`, `nombre`, `apellidos`, `email`, `id_empresa`) 
VALUES ('Sara', 'Sara123$', 'Sara', 'Monzó Fuentes', 'sara@ejemplo.com', NULL);