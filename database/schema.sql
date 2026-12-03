CREATE DATABASE IF NOT EXISTS inventario CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE inventario;

CREATE TABLE roles (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(50) NOT NULL UNIQUE, permisos JSON NOT NULL);
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL, rol_id INT NOT NULL, reset_token VARCHAR(100) NULL,
  reset_expira DATETIME NULL, recuperacion_habilitada TINYINT(1) NOT NULL DEFAULT 0, activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (rol_id) REFERENCES roles(id)
);
CREATE TABLE categorias (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL UNIQUE, descripcion VARCHAR(255) NULL);
CREATE TABLE almacenes (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(80) NOT NULL, ubicacion VARCHAR(150) NULL);
CREATE TABLE productos (
  id INT AUTO_INCREMENT PRIMARY KEY, sku VARCHAR(50) NOT NULL UNIQUE, nombre VARCHAR(120) NOT NULL,
  categoria_id INT NOT NULL, precio DECIMAL(12,2) NOT NULL DEFAULT 0, stock_minimo INT NOT NULL DEFAULT 0,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);
CREATE TABLE existencias (producto_id INT NOT NULL, almacen_id INT NOT NULL, cantidad INT NOT NULL DEFAULT 0,
  PRIMARY KEY(producto_id, almacen_id), FOREIGN KEY(producto_id) REFERENCES productos(id),
  FOREIGN KEY(almacen_id) REFERENCES almacenes(id));
CREATE TABLE movimientos (
  id INT AUTO_INCREMENT PRIMARY KEY, tipo ENUM('entrada','salida','transferencia') NOT NULL,
  producto_id INT NOT NULL, almacen_origen_id INT NULL, almacen_destino_id INT NULL, cantidad INT NOT NULL,
  usuario_id INT NOT NULL, creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY(producto_id) REFERENCES productos(id), FOREIGN KEY(usuario_id) REFERENCES usuarios(id)
);
INSERT INTO roles (nombre, permisos) VALUES
('Administrador', JSON_ARRAY('*')),
('Supervisor', JSON_ARRAY('productos.ver','movimientos.ver','movimientos.crear','reportes.exportar')),
('Trabajador', JSON_ARRAY('productos.ver','movimientos.ver','movimientos.crear'));

