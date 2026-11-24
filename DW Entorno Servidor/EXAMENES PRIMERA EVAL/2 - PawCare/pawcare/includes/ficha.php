<?php
// Ficha de mascota: datos, propietario, historial clínico, vacunas y citas (cada bloque solo si el rol puede verlo)
$m = una('SELECT m.*, p.nombre||" "||p.apellidos AS prop, p.telefono AS ptel, p.email AS pemail, p.id AS pid FROM mascotas m JOIN propietarios p ON p.id=m.propietario_id WHERE m.id=:i', ['i' => (int)($_GET['id'] ?? 0)]);
if (!$m) { titulo_pagina('Ficha no encontrada', 'La mascota no existe.'); return; }
$hoy = date('Y-m-d'); $mid = (int)$m['id'];
$btn = (puede('mascotas', 'editar') ? '<a class="boton boton-secundario" href="' . h(url_tabla('mascotas', ['accion' => 'editar', 'id' => $mid])) . '">Editar mascota</a>' : '')
     . (puede('citas', 'crear') ? '<a class="boton boton-primario" href="' . h(url_tabla('citas', ['accion' => 'nuevo', 'mascota_id' => $mid])) . '">+ Nueva cita</a>' : '');
titulo_pagina('Ficha de ' . $m['nombre'], ucfirst($m['especie']) . ($m['raza'] ? ' · ' . $m['raza'] : ''), $btn);
?>
<div class="caja ficha-cabecera">
  <?= icono('favoritos', 'ico ico-avatar') ?>
  <dl class="ficha-datos">
    <div><dt>Edad</dt><dd><?= h(edad_texto($m['fecha_nacimiento'])) ?></dd></div>
    <div><dt>Sexo</dt><dd><?= h(ucfirst((string)$m['sexo']) ?: '—') ?></dd></div>
    <div><dt>Peso</dt><dd><?= $m['peso'] !== null ? h(number_format((float)$m['peso'], 2, ',', '.')) . ' kg' : '—' ?></dd></div>
    <div><dt>Chip</dt><dd><?= h($m['chip'] ?: 'Sin chip') ?></dd></div>
    <div><dt>Propietario</dt><dd><?= puede('propietarios') ? '<a href="' . h(url_tabla('propietarios', ['q' => $m['prop']])) . '">' . h($m['prop']) . '</a>' : h($m['prop']) ?></dd></div>
    <div><dt>Contacto</dt><dd><a href="tel:<?= h(preg_replace('/\s+/', '', $m['ptel'])) ?>"><?= h($m['ptel']) ?></a></dd></div>
  </dl>
  <?php if ($m['notas']) echo '<p class="ficha-notas"><strong>Notas:</strong> ' . h($m['notas']) . '</p>'; ?>
</div>
<?php if (puede('historial_clinico')) { $hs = consulta('SELECT h.*, e.nombre||" "||e.apellidos AS vet FROM historial_clinico h LEFT JOIN empleados e ON e.id=h.empleado_id WHERE h.mascota_id=:i ORDER BY h.fecha DESC, h.id DESC', ['i' => $mid]); ?>
<div class="caja tabla-contenedor"><div class="caja-cab"><h2>Historial clínico</h2>
  <?= puede('historial_clinico', 'crear') ? '<a class="boton boton-secundario boton-pequeno" href="' . h(url_tabla('historial_clinico', ['accion' => 'nuevo', 'mascota_id' => $mid])) . '">+ Añadir entrada</a>' : '' ?></div>
<?php if (!$hs) echo '<p class="vacio">Sin entradas en el historial.</p>'; else { ?>
<table><thead><tr><th>Fecha</th><th>Veterinario/a</th><th>Peso</th><th>Diagnóstico</th><th>Tratamiento</th><?= puede('historial_clinico', 'editar') ? '<th></th>' : '' ?></tr></thead><tbody>
<?php foreach ($hs as $x) echo '<tr><td data-label="Fecha">' . h(fecha_es($x['fecha'])) . '</td><td data-label="Veterinario/a">' . h($x['vet']) . '</td><td data-label="Peso">' . ($x['peso'] !== null ? h(number_format((float)$x['peso'], 2, ',', '.')) . ' kg' : '—') . '</td><td data-label="Diagnóstico">' . h($x['diagnostico']) . '</td><td data-label="Tratamiento">' . h($x['tratamiento']) . '</td>'
    . (puede('historial_clinico', 'editar') ? '<td class="acciones"><a href="' . h(url_tabla('historial_clinico', ['accion' => 'editar', 'id' => $x['id']])) . '">Editar</a></td>' : '') . '</tr>'; ?>
</tbody></table><?php } ?></div>
<?php } if (puede('vacunas')) { $vs = consulta('SELECT * FROM vacunas WHERE mascota_id=:i ORDER BY fecha_aplicada DESC', ['i' => $mid]); ?>
<div class="caja tabla-contenedor"><div class="caja-cab"><h2>Vacunas</h2>
  <?= puede('vacunas', 'crear') ? '<a class="boton boton-secundario boton-pequeno" href="' . h(url_tabla('vacunas', ['accion' => 'nuevo', 'mascota_id' => $mid])) . '">+ Registrar vacuna</a>' : '' ?></div>
<?php if (!$vs) echo '<p class="vacio">Sin vacunas registradas.</p>'; else { ?>
<table><thead><tr><th>Vacuna</th><th>Aplicada</th><th>Próxima dosis</th><th>Estado</th><th>Lote</th><?= puede('vacunas', 'editar') ? '<th></th>' : '' ?></tr></thead><tbody>
<?php foreach ($vs as $v) {
    $sustituida = false; foreach ($vs as $o) if ($o['nombre'] === $v['nombre'] && $o['fecha_aplicada'] > $v['fecha_aplicada']) $sustituida = true;
    if ($sustituida || !$v['proxima_dosis']) { $est = '<span class="insignia ok">Al día</span>'; }
    else { $dd = (int)((strtotime($v['proxima_dosis']) - strtotime($hoy)) / 86400);
        $est = $dd < 0 ? '<span class="insignia aviso">Vencida</span>' : ($dd <= DIAS_AVISO_VACUNA ? '<span class="insignia info">Próxima (' . $dd . ' d)</span>' : '<span class="insignia ok">Al día</span>'); }
    echo '<tr><td data-label="Vacuna">' . h($v['nombre']) . '</td><td data-label="Aplicada">' . h(fecha_es($v['fecha_aplicada'])) . '</td><td data-label="Próxima dosis">' . ($v['proxima_dosis'] ? h(fecha_es($v['proxima_dosis'])) : '—') . '</td><td data-label="Estado">' . $est . '</td><td data-label="Lote">' . h($v['lote']) . '</td>'
       . (puede('vacunas', 'editar') ? '<td class="acciones"><a href="' . h(url_tabla('vacunas', ['accion' => 'editar', 'id' => $v['id']])) . '">Editar</a></td>' : '') . '</tr>'; } ?>
</tbody></table><?php } ?></div>
<?php } if (puede('citas')) { $cs = consulta('SELECT * FROM citas WHERE mascota_id=:i ORDER BY fecha DESC, hora DESC', ['i' => $mid]); ?>
<div class="caja tabla-contenedor"><div class="caja-cab"><h2>Citas</h2></div>
<?php if (!$cs) echo '<p class="vacio">Sin citas.</p>'; else { ?>
<table><thead><tr><th>Fecha</th><th>Hora</th><th>Motivo</th><th>Estado</th><th>Total</th></tr></thead><tbody>
<?php foreach ($cs as $c) echo '<tr><td data-label="Fecha">' . h(fecha_es($c['fecha'])) . '</td><td data-label="Hora">' . h($c['hora']) . '</td><td data-label="Motivo">' . h($c['motivo']) . '</td><td data-label="Estado"><span class="insignia ' . insignia_clase($c['estado']) . '">' . h($c['estado']) . '</span></td><td data-label="Total">' . h(number_format((float)$c['total'], 2, ',', '.')) . ' €</td></tr>'; ?>
</tbody></table><?php } ?></div>
<?php } ?>
