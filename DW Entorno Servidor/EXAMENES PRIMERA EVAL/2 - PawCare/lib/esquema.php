<?php
// Introspección del esquema: el CRUD genérico se adapta a cualquier tabla (PK, FKs, tipos)

const TABLAS_INFO = [   // nombre legible, icono (carpeta assets/icons) y descripción
    'propietarios'      => ['Propietarios', 'perfil', 'Titulares de las mascotas'],
    'mascotas'          => ['Mascotas', 'favoritos', 'Pacientes de la clínica'],
    'historial_clinico' => ['Historial clínico', 'historial', 'Diagnósticos y tratamientos'],
    'vacunas'           => ['Vacunas', 'medicamentos', 'Vacunas aplicadas y próximas dosis'],
    'citas'             => ['Citas', 'citas', 'Agenda de consultas y servicios'],
    'lineas_cita'       => ['Líneas de cita', 'alimentacion', 'Servicios y productos de cada cita'],
    'facturas'          => ['Facturas', 'historial', 'Facturación de las citas'],
    'pagos'             => ['Pagos', 'mensajes', 'Cobros de las facturas'],
    'productos'         => ['Productos y servicios', 'medicamentos', 'Catálogo: servicios, medicación y accesorios'],
    'categorias'        => ['Categorías', 'ajustes', 'Clasificación del catálogo'],
    'proveedores'       => ['Proveedores', 'llamadas', 'Empresas que nos suministran'],
    'almacenes'         => ['Almacenes', 'localizacion', 'Farmacia y almacenes'],
    'inventario'        => ['Inventario', 'alimentacion', 'Unidades por almacén'],
    'empleados'         => ['Equipo', 'veterinarios', 'Veterinarios y personal'],
    'usuarios'          => ['Usuarios', 'perfil', 'Cuentas de acceso a la aplicación'],
    'roles'             => ['Permisos por rol', 'ajustes', 'Qué tablas y acciones puede usar cada rol'],
    'tipos_rol'         => ['Roles', 'ajustes', 'Tipos de rol disponibles'],
    'registro_actividad'=> ['Registro de actividad', 'historial', 'Quién ha hecho qué y cuándo'],
];
const ETIQ_COL = [
    'telefono' => 'Teléfono', 'direccion' => 'Dirección', 'descripcion' => 'Descripción', 'contrasena' => 'Contraseña',
    'codigo_postal' => 'Código postal', 'categoria_id' => 'Categoría', 'proveedor_id' => 'Proveedor', 'propietario_id' => 'Propietario',
    'mascota_id' => 'Mascota', 'empleado_id' => 'Veterinario/a', 'cita_id' => 'Cita', 'producto_id' => 'Producto', 'almacen_id' => 'Almacén',
    'factura_id' => 'Factura', 'idrol' => 'Rol', 'rol' => 'Rol', 'puede_crear' => 'Puede crear', 'puede_editar' => 'Puede editar',
    'puede_borrar' => 'Puede borrar', 'diagnostico' => 'Diagnóstico', 'proxima_dosis' => 'Próxima dosis', 'base_imponible' => 'Base imponible',
    'ubicacion' => 'Ubicación', 'numero' => 'Número', 'metodo' => 'Método', 'referencia' => 'Referencia', 'fecha_nacimiento' => 'Nacimiento',
    'accion' => 'Acción', 'registro_id' => 'Registro', 'stock_minimo' => 'Stock mínimo', 'precio_unitario' => 'Precio unitario',
    'salario' => 'Salario', 'fecha_alta' => 'Fecha de alta', 'fecha_aplicada' => 'Aplicada', 'id' => 'ID', 'iva' => 'IVA',
];
const ENUMS = [
    'citas.estado' => ['pendiente', 'confirmada', 'completada', 'cancelada'],
    'facturas.estado' => ['pendiente', 'pagada', 'anulada'],
    'pagos.metodo' => ['tarjeta', 'efectivo', 'bizum', 'transferencia'],
    'mascotas.especie' => ['perro', 'gato', 'ave', 'conejo', 'reptil', 'otro'],
    'mascotas.sexo' => ['macho', 'hembra'],
    'empleados.puesto' => ['Veterinario/a', 'Auxiliar', 'Recepción'],
];
const ETIQUETA_SQL = [  // texto legible de un registro (para desplegables y buscador)
    'propietarios' => "nombre||' '||apellidos", 'empleados' => "nombre||' '||apellidos",
    'mascotas' => "nombre||' ('||(SELECT p.nombre||' '||p.apellidos FROM propietarios p WHERE p.id=mascotas.propietario_id)||')'",
    'citas' => "'#'||id||' · '||fecha||' '||hora||' · '||(SELECT m.nombre FROM mascotas m WHERE m.id=citas.mascota_id)",
    'facturas' => 'numero', 'productos' => 'nombre', 'categorias' => 'nombre', 'proveedores' => 'nombre',
    'almacenes' => 'nombre', 'tipos_rol' => 'nombre',
];
const COLS_DINERO = ['precio', 'total', 'salario', 'importe', 'base_imponible', 'iva', 'precio_unitario'];
const COLS_TEXTAREA = ['notas', 'diagnostico', 'tratamiento', 'descripcion', 'detalle'];

function nombre_tabla(string $t): string { return TABLAS_INFO[$t][0] ?? ucfirst(str_replace('_', ' ', $t)); }
function etiqueta(string $c): string { return ETIQ_COL[$c] ?? ucfirst(str_replace('_', ' ', $c)); }

function icono(string $n, string $clase = 'ico'): string {   // SVG inline del kit; el trazo hereda currentColor
    static $c = [];
    $f = __DIR__ . '/../assets/icons/' . basename($n) . '.svg';
    if (!isset($c[$n])) $c[$n] = is_file($f) ? str_replace(['#2D3748', 'role="img"'], ['currentColor', 'aria-hidden="true"'], file_get_contents($f)) : '';
    return '<span class="' . h($clase) . '">' . $c[$n] . '</span>';
}

function tabla_real(string $t): ?string {
    return una("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' AND name=:n", ['n' => $t])['name'] ?? null;
}
function columnas(string $t): array { return tabla_real($t) ? consulta('PRAGMA table_info("' . $t . '")') : []; }
function clave_primaria(array $cols): ?string { foreach ($cols as $c) if ((int)$c['pk'] === 1) return $c['name']; return null; }
function claves_foraneas(string $t): array {
    $o = [];
    if (tabla_real($t)) foreach (consulta('PRAGMA foreign_key_list("' . $t . '")') as $f) $o[$f['from']] = ['tabla' => $f['table'], 'a' => $f['to']];
    return $o;
}
function etiqueta_sql(string $t): string { return ETIQUETA_SQL[$t] ?? 'CAST("' . (clave_primaria(columnas($t)) ?? 'rowid') . '" AS TEXT)'; }
function opciones_fk(string $t, string $pk = 'id'): array {   // [id => texto legible]
    static $c = [];
    if (!isset($c[$t])) {
        $c[$t] = [];
        if (tabla_real($t)) foreach (consulta('SELECT "' . $pk . '" AS v, ' . etiqueta_sql($t) . ' AS e FROM "' . $t . '" ORDER BY e COLLATE NOCASE') as $f) $c[$t][$f['v']] = $f['e'];
    }
    return $c[$t];
}

/** Decide el tipo de control de formulario según nombre/tipo de columna y claves foráneas */
function campo_info(string $t, array $c, array $fks): array {
    $n = $c['name']; $tipo = strtoupper($c['type']);
    if (isset($fks[$n])) return ['tipo' => 'select', 'opciones' => opciones_fk($fks[$n]['tabla'], $fks[$n]['a']), 'fk' => true];
    if (isset(ENUMS["$t.$n"])) return ['tipo' => 'select', 'opciones' => array_combine(ENUMS["$t.$n"], ENUMS["$t.$n"]), 'fk' => false];
    if ($n === 'contrasena') return ['tipo' => 'password'];
    if ($n === 'email') return ['tipo' => 'email'];
    if ($n === 'telefono') return ['tipo' => 'tel'];
    if ($n === 'hora') return ['tipo' => 'time'];
    if ($n === 'fecha' || str_starts_with($n, 'fecha_') || $n === 'proxima_dosis') return ['tipo' => 'date'];
    if (in_array($n, COLS_TEXTAREA, true)) return ['tipo' => 'textarea'];
    if (str_starts_with($n, 'puede_')) return ['tipo' => 'select', 'opciones' => ['0' => 'No', '1' => 'Sí'], 'fk' => false];
    if ($tipo === 'INTEGER') return ['tipo' => 'number', 'step' => '1'];
    if ($tipo === 'REAL') return ['tipo' => 'number', 'step' => '0.01'];
    return ['tipo' => 'text'];
}

/** HTML de una celda del listado: FKs legibles, dinero formateado, estados como insignias */
function celda(string $t, string $c, $v, array $fks): string {
    if ($v === null || $v === '') return '<span class="vacio">—</span>';
    if (isset($fks[$c])) return h(opciones_fk($fks[$c]['tabla'], $fks[$c]['a'])[$v] ?? $v);
    if (in_array($c, COLS_DINERO, true)) return h(number_format((float)$v, 2, ',', '.')) . ' €';
    if ($c === 'estado') return '<span class="insignia ' . insignia_clase((string)$v) . '">' . h($v) . '</span>';
    if (str_starts_with($c, 'puede_')) return $v ? 'Sí' : 'No';
    if ($c === 'fecha' || str_starts_with($c, 'fecha_') || $c === 'proxima_dosis') return h(fecha_es((string)$v));
    return h($v);
}
function insignia_clase(string $e): string {
    return ['completada' => 'ok', 'pagada' => 'ok', 'confirmada' => 'conf', 'pendiente' => 'info', 'cancelada' => 'aviso', 'anulada' => 'aviso'][$e] ?? 'info';
}
function fecha_es(string $f): string { $d = DateTime::createFromFormat('Y-m-d', substr($f, 0, 10)); return $d ? $d->format('d/m/Y') . (strlen($f) > 10 ? substr($f, 10) : '') : $f; }
function edad_texto(?string $nac): string {
    $d = $nac ? DateTime::createFromFormat('Y-m-d', $nac) : null; if (!$d) return '—';
    $i = $d->diff(new DateTime('today')); return $i->y >= 1 ? $i->y . ($i->y == 1 ? ' año' : ' años') : max(1, $i->m) . ' meses';
}
