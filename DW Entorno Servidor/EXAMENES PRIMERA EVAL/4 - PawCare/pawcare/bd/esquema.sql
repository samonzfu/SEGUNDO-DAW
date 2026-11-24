-- PawCare · esquema SQLite (18 tablas). Las claves foráneas se activan con PRAGMA foreign_keys=ON.
CREATE TABLE tipos_rol(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL UNIQUE);
CREATE TABLE usuarios(id INTEGER PRIMARY KEY AUTOINCREMENT, usuario TEXT NOT NULL UNIQUE, contrasena TEXT NOT NULL, nombre TEXT NOT NULL,
  rol INTEGER NOT NULL REFERENCES tipos_rol(id));
CREATE TABLE roles(id INTEGER PRIMARY KEY AUTOINCREMENT, idrol INTEGER NOT NULL REFERENCES tipos_rol(id), tabla TEXT NOT NULL,
  puede_crear INTEGER NOT NULL DEFAULT 0, puede_editar INTEGER NOT NULL DEFAULT 0, puede_borrar INTEGER NOT NULL DEFAULT 0, UNIQUE(idrol, tabla));
CREATE TABLE propietarios(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, apellidos TEXT NOT NULL, telefono TEXT NOT NULL,
  email TEXT, direccion TEXT, ciudad TEXT, provincia TEXT, codigo_postal TEXT);
CREATE TABLE empleados(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, apellidos TEXT NOT NULL, email TEXT, telefono TEXT,
  puesto TEXT NOT NULL, salario REAL, fecha_alta TEXT);
CREATE TABLE mascotas(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, especie TEXT NOT NULL, raza TEXT, sexo TEXT,
  fecha_nacimiento TEXT, chip TEXT UNIQUE, peso REAL, propietario_id INTEGER NOT NULL REFERENCES propietarios(id), notas TEXT);
CREATE TABLE categorias(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, descripcion TEXT);
CREATE TABLE proveedores(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, contacto TEXT, telefono TEXT, email TEXT, ciudad TEXT);
CREATE TABLE productos(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, precio REAL NOT NULL, stock INTEGER NOT NULL DEFAULT 0,
  stock_minimo INTEGER NOT NULL DEFAULT 0, categoria_id INTEGER REFERENCES categorias(id), proveedor_id INTEGER REFERENCES proveedores(id));
CREATE TABLE citas(id INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT NOT NULL, hora TEXT NOT NULL, mascota_id INTEGER NOT NULL REFERENCES mascotas(id),
  empleado_id INTEGER REFERENCES empleados(id), motivo TEXT NOT NULL, estado TEXT NOT NULL DEFAULT 'pendiente', total REAL NOT NULL DEFAULT 0);
CREATE TABLE lineas_cita(id INTEGER PRIMARY KEY AUTOINCREMENT, cita_id INTEGER NOT NULL REFERENCES citas(id) ON DELETE CASCADE,
  producto_id INTEGER NOT NULL REFERENCES productos(id), cantidad INTEGER NOT NULL DEFAULT 1, precio_unitario REAL NOT NULL);
CREATE TABLE facturas(id INTEGER PRIMARY KEY AUTOINCREMENT, numero TEXT NOT NULL UNIQUE, cita_id INTEGER NOT NULL REFERENCES citas(id),
  fecha TEXT NOT NULL, base_imponible REAL NOT NULL, iva REAL NOT NULL, total REAL NOT NULL, estado TEXT NOT NULL DEFAULT 'pendiente');
CREATE TABLE pagos(id INTEGER PRIMARY KEY AUTOINCREMENT, factura_id INTEGER NOT NULL REFERENCES facturas(id), fecha TEXT NOT NULL,
  importe REAL NOT NULL, metodo TEXT NOT NULL, referencia TEXT);
CREATE TABLE almacenes(id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, direccion TEXT, ciudad TEXT);
CREATE TABLE inventario(id INTEGER PRIMARY KEY AUTOINCREMENT, almacen_id INTEGER NOT NULL REFERENCES almacenes(id),
  producto_id INTEGER NOT NULL REFERENCES productos(id), unidades INTEGER NOT NULL DEFAULT 0, ubicacion TEXT);
CREATE TABLE historial_clinico(id INTEGER PRIMARY KEY AUTOINCREMENT, mascota_id INTEGER NOT NULL REFERENCES mascotas(id), fecha TEXT NOT NULL,
  empleado_id INTEGER REFERENCES empleados(id), peso REAL, diagnostico TEXT NOT NULL, tratamiento TEXT);
CREATE TABLE vacunas(id INTEGER PRIMARY KEY AUTOINCREMENT, mascota_id INTEGER NOT NULL REFERENCES mascotas(id), nombre TEXT NOT NULL,
  fecha_aplicada TEXT NOT NULL, proxima_dosis TEXT, lote TEXT, empleado_id INTEGER REFERENCES empleados(id));
CREATE TABLE registro_actividad(id INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT NOT NULL, usuario TEXT NOT NULL, accion TEXT NOT NULL,
  tabla TEXT, registro_id TEXT, detalle TEXT);
