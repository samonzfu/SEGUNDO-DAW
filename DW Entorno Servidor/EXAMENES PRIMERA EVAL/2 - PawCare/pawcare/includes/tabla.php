<?php
// Listado genérico: búsqueda, ordenación por columna, paginación, exportación CSV y acciones según permisos
$q = trim((string)($_GET['q'] ?? '')); $pagina = (int)($_GET['pagina'] ?? 1);
$defOrden = ['citas' => ['fecha', 'desc'], 'registro_actividad' => ['id', 'desc']][$tabla] ?? [$pk, 'asc'];
$orden = (string)($_GET['orden'] ?? $defOrden[0]); $dir = (string)($_GET['dir'] ?? ($orden === $defOrden[0] ? $defOrden[1] : 'asc'));
$vis = array_values(array_filter($cols, fn($c) => $c['name'] !== 'contrasena'));   // el hash nunca se muestra
$r = crud_listar($tabla, $cols, $pk, $q, $orden, $dir, $pagina);
$base = ['q' => $q, 'orden' => $r['orden'], 'dir' => strtolower($r['dir'])];
?>
<div class="barra-herramientas">
  <form method="get" class="buscador-tabla" role="search">
    <input type="hidden" name="tabla" value="<?= h($tabla) ?>">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Buscar en <?= h(mb_strtolower(nombre_tabla($tabla))) ?>…" aria-label="Buscar en la tabla">
    <button class="boton boton-secundario" type="submit">Buscar</button>
    <?php if ($q !== '') { ?><a class="enlace" href="<?= h(url_tabla($tabla)) ?>">Limpiar</a><?php } ?>
  </form>
  <div class="herramientas-der">
    <span class="contador"><?= (int)$r['total'] ?> registro<?= $r['total'] == 1 ? '' : 's' ?></span>
    <a class="boton boton-secundario" href="exportar.php?<?= h(http_build_query(['tabla' => $tabla] + $base)) ?>">Exportar CSV</a>
  </div>
</div>
<div class="caja tabla-contenedor">
<table>
<thead><tr>
<?php foreach ($vis as $c) {
    $n = $c['name']; $esta = $r['orden'] === $n; $nd = $esta && strtolower($r['dir']) === 'asc' ? 'desc' : 'asc';
    echo '<th scope="col"' . ($esta ? ' aria-sort="' . (strtolower($r['dir']) === 'asc' ? 'ascending' : 'descending') . '"' : '') . '><a class="orden" href="' . h(url_tabla($tabla, ['q' => $q, 'orden' => $n, 'dir' => $nd])) . '">' . h(etiqueta($n)) . ($esta ? (strtolower($r['dir']) === 'asc' ? ' ▲' : ' ▼') : '') . '</a></th>';
} ?>
<th scope="col">Acciones</th></tr></thead>
<tbody>
<?php if (!$r['filas']) echo '<tr><td colspan="' . (count($vis) + 1) . '" class="vacio-fila">No hay registros' . ($q !== '' ? ' que coincidan con la búsqueda' : '') . '.</td></tr>'; ?>
<?php foreach ($r['filas'] as $fila) { $id = (string)$fila[$pk]; ?>
<tr>
<?php foreach ($vis as $c) echo '<td data-label="' . h(etiqueta($c['name'])) . '">' . celda($tabla, $c['name'], $fila[$c['name']], $fks) . '</td>'; ?>
<td class="acciones">
  <?php if ($tabla === 'mascotas') echo '<a href="?vista=ficha&id=' . urlencode($id) . '">Ficha</a>'; ?>
  <?php if ($p['puede_editar']) echo '<a href="' . h(url_tabla($tabla, ['accion' => 'editar', 'id' => $id])) . '">Editar</a>'; ?>
  <?php if ($p['puede_borrar']) { ?>
  <form method="post" action="<?= h(url_tabla($tabla)) ?>" class="en-linea" data-confirm="¿Seguro que quieres eliminar este registro?">
    <?= csrf_campo() ?><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= h($id) ?>">
    <?php foreach (['q' => $q, 'orden' => $r['orden'], 'dir' => strtolower($r['dir']), 'pagina' => $r['pagina']] as $k => $v) echo '<input type="hidden" name="' . $k . '" value="' . h($v) . '">'; ?>
    <button type="submit" class="enlace eliminar">Eliminar</button>
  </form>
  <?php } ?>
</td></tr>
<?php } ?>
</tbody></table>
</div>
<?php if ($r['paginas'] > 1) { $u = fn($n) => h(url_tabla($tabla, $base + ['pagina' => $n])); ?>
<nav class="paginacion" aria-label="Paginación">
  <?php if ($r['pagina'] > 1) echo '<a href="' . $u($r['pagina'] - 1) . '">← Anterior</a>'; ?>
  <?php for ($i = max(1, $r['pagina'] - 2); $i <= min($r['paginas'], $r['pagina'] + 2); $i++) echo $i == $r['pagina'] ? '<span class="actual" aria-current="page">' . $i . '</span>' : '<a href="' . $u($i) . '">' . $i . '</a>'; ?>
  <?php if ($r['pagina'] < $r['paginas']) echo '<a href="' . $u($r['pagina'] + 1) . '">Siguiente →</a>'; ?>
  <span class="contador">Página <?= $r['pagina'] ?> de <?= $r['paginas'] ?></span>
</nav>
<?php } ?>
