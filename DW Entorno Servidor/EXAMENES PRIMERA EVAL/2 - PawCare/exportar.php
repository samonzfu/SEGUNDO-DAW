<?php
// Exporta a CSV (separador ;, UTF-8 con BOM para Excel) el listado de una tabla respetando permisos y filtros
require __DIR__ . '/config.php'; require __DIR__ . '/lib/db.php'; require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/esquema.php'; require __DIR__ . '/lib/crud.php';
iniciar_sesion();
if (!logueado()) prohibido('Inicia sesión para exportar.');
$tabla = (string)($_GET['tabla'] ?? '');
if (!puede($tabla)) prohibido('No tienes acceso a esta tabla.');
$cols = array_values(array_filter(columnas($tabla), fn($c) => $c['name'] !== 'contrasena'));
$pk = clave_primaria($cols); $fks = claves_foraneas($tabla);
$r = crud_listar($tabla, $cols, $pk, trim((string)($_GET['q'] ?? '')), (string)($_GET['orden'] ?? ''), (string)($_GET['dir'] ?? 'asc'), 1, true);
registrar('exportar', $tabla, null, count($r['filas']) . ' filas');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="pawcare_' . $tabla . '_' . date('Ymd') . '.csv"');
$o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
$seguro = fn($v) => is_string($v) && $v !== '' && strpbrk($v[0], "=+-@") ? "'" . $v : $v;   // evita inyección de fórmulas en Excel
fputcsv($o, array_map(fn($c) => etiqueta($c['name']), $cols), ';');
foreach ($r['filas'] as $f) {
    fputcsv($o, array_map(fn($c) => $seguro(isset($fks[$c['name']]) ? (opciones_fk($fks[$c['name']]['tabla'], $fks[$c['name']]['a'])[$f[$c['name']]] ?? $f[$c['name']]) : $f[$c['name']]), $cols), ';');
}
