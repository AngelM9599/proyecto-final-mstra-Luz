USE inventario;
INSERT INTO roles (nombre,permisos) VALUES
('Administrador', JSON_ARRAY('*')),
('Supervisor', JSON_ARRAY('productos.ver','movimientos.ver','movimientos.crear','reportes.exportar')),
('Trabajador', JSON_ARRAY('productos.ver','movimientos.ver','movimientos.crear'))
ON DUPLICATE KEY UPDATE permisos=VALUES(permisos);

INSERT INTO categorias(nombre,descripcion) VALUES
('Electronica','Dispositivos y accesorios'),('Oficina','Papeleria y equipo'),('Limpieza','Insumos de limpieza'),('Seguridad','Equipo de proteccion'),('Herramientas','Herramientas de trabajo'),('Consumibles','Materiales operativos')
ON DUPLICATE KEY UPDATE descripcion=VALUES(descripcion);
INSERT INTO almacenes(nombre,ubicacion) VALUES
('Principal','Sucursal principal'),('Norte','Bodega norte'),('Sur','Bodega sur'),('Transito','Mercancia en traslado')
ON DUPLICATE KEY UPDATE ubicacion=VALUES(ubicacion);
INSERT INTO productos(nombre,categoria_id,precio,stock_minimo) VALUES
('Teclado inalambrico',(SELECT id FROM categorias WHERE nombre='Electronica'),650,8),('Mouse ergonomico',(SELECT id FROM categorias WHERE nombre='Electronica'),420,10),('Monitor 24 pulgadas',(SELECT id FROM categorias WHERE nombre='Electronica'),3200,4),('Resma papel carta',(SELECT id FROM categorias WHERE nombre='Oficina'),145,20),('Boligrafo azul caja',(SELECT id FROM categorias WHERE nombre='Oficina'),95,15),('Carpeta tamano carta',(SELECT id FROM categorias WHERE nombre='Oficina'),48,25),('Jabon liquido 1L',(SELECT id FROM categorias WHERE nombre='Limpieza'),78,12),('Toalla de papel',(SELECT id FROM categorias WHERE nombre='Limpieza'),65,18),('Casco industrial',(SELECT id FROM categorias WHERE nombre='Seguridad'),390,6),('Guantes anticorte',(SELECT id FROM categorias WHERE nombre='Seguridad'),180,10),('Taladro inalambrico',(SELECT id FROM categorias WHERE nombre='Herramientas'),1850,3),('Juego destornilladores',(SELECT id FROM categorias WHERE nombre='Herramientas'),340,5),('Cinta adhesiva',(SELECT id FROM categorias WHERE nombre='Consumibles'),32,30),('Etiquetas termicas',(SELECT id FROM categorias WHERE nombre='Consumibles'),220,10),('Bateria AA paquete',(SELECT id FROM categorias WHERE nombre='Consumibles'),115,15);
INSERT INTO existencias(producto_id,almacen_id,cantidad)
SELECT p.id,a.id,CASE WHEN a.nombre='Principal' THEN 35 WHEN a.nombre='Norte' THEN 18 ELSE 9 END FROM productos p CROSS JOIN almacenes a WHERE 1=1
ON DUPLICATE KEY UPDATE cantidad=VALUES(cantidad);
