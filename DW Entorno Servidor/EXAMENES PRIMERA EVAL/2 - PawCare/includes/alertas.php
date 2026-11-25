<?php
// Alertas: vacunas próximas o vencidas y productos con stock bajo
titulo_pagina('Alertas', 'Vacunas que toca avisar (próximos ' . DIAS_AVISO_VACUNA . ' días o vencidas) y productos por reponer');
$hoy = date('Y-m-d'); $hay = false;
if (puede('vacunas')) { $hay = true; $vs = vacunas_alerta(); ?>
<div class="caja tabla-contenedor"><h2>Vacunas pendientes (<?= count($vs) ?>)</h2>
<?php if (!$vs) echo '<p class="vacio">No hay vacunas pendientes de avisar. ¡Todo al día!</p>'; else { ?>
<table><thead><tr><th>Mascota</th><th>Vacuna</th><th>Próxima dosis</th><th>Estado</th><th>Propietario</th><th>Teléfono</th></tr></thead><tbody>
<?php foreach ($vs as $v) { $venc = $v['proxima_dosis'] < $hoy; $dd = (int)((strtotime($v['proxima_dosis']) - strtotime($hoy)) / 86400);
    echo '<tr><td data-label="Mascota"><a href="?vista=ficha&id=' . (int)$v['mid'] . '">' . h($v['mascota']) . '</a></td><td data-label="Vacuna">' . h($v['nombre']) . '</td><td data-label="Próxima dosis">' . h(fecha_es($v['proxima_dosis'])) . '</td>'
       . '<td data-label="Estado"><span class="insignia ' . ($venc ? 'aviso' : 'info') . '">' . ($venc ? 'Vencida hace ' . abs($dd) . ' d' : ($dd === 0 ? 'Hoy' : 'En ' . $dd . ' d')) . '</span></td>'
       . '<td data-label="Propietario">' . h($v['propietario']) . '</td><td data-label="Teléfono"><a href="tel:' . h(preg_replace('/\s+/', '', $v['telefono'])) . '">' . h($v['telefono']) . '</a></td></tr>'; } ?>
</tbody></table><?php } ?></div>
<?php }
if (puede('productos')) { $hay = true; $ps = stock_bajo(); ?>
<div class="caja tabla-contenedor"><h2>Stock bajo (<?= count($ps) ?>)</h2>
<?php if (!$ps) echo '<p class="vacio">Todos los productos están por encima del stock mínimo.</p>'; else { ?>
<table><thead><tr><th>Producto</th><th>Categoría</th><th>Stock</th><th>Mínimo</th><th>Estado</th><?= puede('productos', 'editar') ? '<th>Acciones</th>' : '' ?></tr></thead><tbody>
<?php foreach ($ps as $p2) echo '<tr><td data-label="Producto">' . h($p2['nombre']) . '</td><td data-label="Categoría">' . h($p2['categoria']) . '</td><td data-label="Stock"><strong>' . (int)$p2['stock'] . '</strong></td><td data-label="Mínimo">' . (int)$p2['stock_minimo'] . '</td>'
    . '<td data-label="Estado"><span class="insignia ' . ($p2['stock'] < $p2['stock_minimo'] ? 'aviso' : 'info') . '">' . ($p2['stock'] < $p2['stock_minimo'] ? 'Bajo mínimo' : 'En el mínimo') . '</span></td>'
    . (puede('productos', 'editar') ? '<td class="acciones"><a href="' . h(url_tabla('productos', ['accion' => 'editar', 'id' => $p2['id']])) . '">Actualizar stock</a></td>' : '') . '</tr>'; ?>
</tbody></table><?php } ?></div>
<?php }
if (!$hay) echo '<div class="caja"><p>Tu rol no tiene alertas asignadas.</p></div>';
