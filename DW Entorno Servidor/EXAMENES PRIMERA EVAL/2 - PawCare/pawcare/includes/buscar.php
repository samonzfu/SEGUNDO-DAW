<?php
// Búsqueda global por nombre de mascota, chip, raza o datos del propietario
$q = trim((string)($_GET['q'] ?? ''));
titulo_pagina('Búsqueda', $q === '' ? 'Escribe un nombre, un chip o un teléfono' : 'Resultados para «' . $q . '»');
if (mb_strlen($q) < 2) { echo '<div class="caja"><p class="vacio">Escribe al menos 2 caracteres.</p></div>'; return; }
$ms = consulta('SELECT m.*, p.nombre||" "||p.apellidos AS prop FROM mascotas m JOIN propietarios p ON p.id=m.propietario_id
    WHERE m.nombre LIKE :q OR m.chip LIKE :q OR m.raza LIKE :q OR p.nombre||" "||p.apellidos LIKE :q OR p.telefono LIKE :q ORDER BY m.nombre LIMIT 30', ['q' => '%' . $q . '%']);
?>
<div class="caja tabla-contenedor"><h2>Mascotas (<?= count($ms) ?>)</h2>
<?php if (!$ms) echo '<p class="vacio">Ninguna mascota coincide.</p>'; else { ?>
<table><thead><tr><th>Nombre</th><th>Especie</th><th>Raza</th><th>Chip</th><th>Propietario</th><th></th></tr></thead><tbody>
<?php foreach ($ms as $m) echo '<tr><td data-label="Nombre"><strong>' . h($m['nombre']) . '</strong></td><td data-label="Especie">' . h($m['especie']) . '</td><td data-label="Raza">' . h($m['raza']) . '</td><td data-label="Chip">' . h($m['chip'] ?: '—') . '</td><td data-label="Propietario">' . h($m['prop']) . '</td><td class="acciones"><a href="?vista=ficha&id=' . (int)$m['id'] . '">Ver ficha</a></td></tr>'; ?>
</tbody></table><?php } ?></div>
<?php if (puede('propietarios')) { $ps = consulta('SELECT * FROM propietarios WHERE nombre||" "||apellidos LIKE :q OR telefono LIKE :q OR email LIKE :q ORDER BY apellidos LIMIT 30', ['q' => '%' . $q . '%']); ?>
<div class="caja tabla-contenedor"><h2>Propietarios (<?= count($ps) ?>)</h2>
<?php if (!$ps) echo '<p class="vacio">Ningún propietario coincide.</p>'; else { ?>
<table><thead><tr><th>Nombre</th><th>Teléfono</th><th>Correo</th><th>Ciudad</th></tr></thead><tbody>
<?php foreach ($ps as $p3) echo '<tr><td data-label="Nombre">' . h($p3['nombre'] . ' ' . $p3['apellidos']) . '</td><td data-label="Teléfono">' . h($p3['telefono']) . '</td><td data-label="Correo">' . h($p3['email']) . '</td><td data-label="Ciudad">' . h($p3['ciudad']) . '</td></tr>'; ?>
</tbody></table><?php } ?></div>
<?php } ?>
