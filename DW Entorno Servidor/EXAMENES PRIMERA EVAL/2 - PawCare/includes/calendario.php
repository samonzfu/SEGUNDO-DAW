<?php
// Calendario mensual de citas (semana a partir del lunes). Cada cita enlaza a su edición o a la ficha de la mascota
$mes = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string)($_GET['mes'] ?? '')) ? $_GET['mes'] : date('Y-m');
$ini = new DateTime($mes . '-01'); $nd = (int)$ini->format('t'); $off = (int)$ini->format('N') - 1; $hoy = date('Y-m-d');
$nm = ['', 'enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$ant = (clone $ini)->modify('-1 month')->format('Y-m'); $sig = (clone $ini)->modify('+1 month')->format('Y-m');
titulo_pagina('Calendario de citas', ucfirst($nm[(int)$ini->format('n')]) . ' ' . $ini->format('Y'),
    '<a class="boton boton-secundario" href="?vista=calendario&mes=' . $ant . '" aria-label="Mes anterior">←</a><a class="boton boton-secundario" href="?vista=calendario">Hoy</a><a class="boton boton-secundario" href="?vista=calendario&mes=' . $sig . '" aria-label="Mes siguiente">→</a>'
    . (puede('citas', 'crear') ? '<a class="boton boton-primario" href="' . h(url_tabla('citas', ['accion' => 'nuevo'])) . '">+ Nueva cita</a>' : ''));
$por = [];
foreach (consulta('SELECT c.*, m.nombre AS mascota FROM citas c JOIN mascotas m ON m.id=c.mascota_id WHERE strftime("%Y-%m",c.fecha)=:m ORDER BY c.hora', ['m' => $mes]) as $c) $por[$c['fecha']][] = $c;
?>
<div class="leyenda-estados" aria-label="Leyenda de estados"><span class="insignia info">Pendiente</span><span class="insignia conf">Confirmada</span><span class="insignia ok">Completada</span><span class="insignia aviso">Cancelada</span></div>
<div class="calendario" role="grid" aria-label="Calendario de <?= h($nm[(int)$ini->format('n')]) ?>">
<?php foreach (['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'] as $d) echo '<div class="cal-cab" role="columnheader">' . $d . '</div>';
for ($i = 0; $i < $off; $i++) echo '<div class="dia dia-vacio"></div>';
for ($d = 1; $d <= $nd; $d++) {
    $f = $mes . '-' . sprintf('%02d', $d); $cs = $por[$f] ?? [];
    echo '<div class="dia' . ($f === $hoy ? ' hoy' : '') . (!$cs ? ' sin-citas' : '') . '"><span class="dia-num">' . $d . '</span>';
    foreach (array_slice($cs, 0, 3) as $c) {
        $href = puede('citas', 'editar') ? url_tabla('citas', ['accion' => 'editar', 'id' => $c['id']]) : (puede('mascotas') ? '?vista=ficha&id=' . $c['mascota_id'] : url_tabla('citas', ['q' => $f]));
        echo '<a class="evento ' . insignia_clase($c['estado']) . '" href="' . h($href) . '" title="' . h($c['motivo'] . ' · ' . $c['estado']) . '"><b>' . h($c['hora']) . '</b> ' . h($c['mascota']) . '</a>';
    }
    if (count($cs) > 3) echo '<a class="mas" href="' . h(url_tabla('citas', ['q' => $f])) . '">+' . (count($cs) - 3) . ' más</a>';
    echo '</div>';
} ?>
</div>
