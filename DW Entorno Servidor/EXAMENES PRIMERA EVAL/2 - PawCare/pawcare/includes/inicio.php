<?php
// Panel de inicio: tarjetas resumen, gráficas, próximas citas (solo lo que el rol puede ver)
$hoy = date('Y-m-d'); $meses = ['01'=>'ene','02'=>'feb','03'=>'mar','04'=>'abr','05'=>'may','06'=>'jun','07'=>'jul','08'=>'ago','09'=>'sep','10'=>'oct','11'=>'nov','12'=>'dic'];
$dias = ['domingo','lunes','martes','miércoles','jueves','viernes','sábado'];
titulo_pagina('Hola, ' . explode(' ', trim($_SESSION['nombre'] ?? ''))[0], ucfirst($dias[(int)date('w')]) . ', ' . date('d/m/Y') . ' · Cuida lo que más te importa',
    (puede('citas', 'crear') ? '<a class="boton boton-primario" href="' . h(url_tabla('citas', ['accion' => 'nuevo'])) . '">+ Nueva cita</a>' : '') .
    (puede('mascotas', 'crear') ? '<a class="boton boton-secundario" href="' . h(url_tabla('mascotas', ['accion' => 'nuevo'])) . '">+ Nueva mascota</a>' : ''));

$tarjetas = [];
if (puede('citas')) {
    $tarjetas[] = ['Citas de hoy', escalar('SELECT COUNT(*) FROM citas WHERE fecha=:h AND estado!="cancelada"', ['h' => $hoy]), 'citas', url_tabla('citas', ['q' => $hoy]), ''];
    $tarjetas[] = ['Citas próximos 7 días', escalar('SELECT COUNT(*) FROM citas WHERE fecha>:h AND fecha<=date(:h,"+7 days") AND estado!="cancelada"', ['h' => $hoy]), 'citas', '?vista=calendario', ''];
}
if (puede('mascotas')) $tarjetas[] = ['Mascotas', escalar('SELECT COUNT(*) FROM mascotas'), 'favoritos', url_tabla('mascotas'), ''];
if (puede('propietarios')) $tarjetas[] = ['Propietarios', escalar('SELECT COUNT(*) FROM propietarios'), 'perfil', url_tabla('propietarios'), ''];
if (puede('vacunas')) { $nv = count(vacunas_alerta()); $tarjetas[] = ['Vacunas por avisar', $nv, 'medicamentos', '?vista=alertas', $nv ? 'alerta' : '']; }
if (puede('productos')) { $ns = count(stock_bajo()); $tarjetas[] = ['Productos con stock bajo', $ns, 'alimentacion', '?vista=alertas', $ns ? 'alerta' : '']; }
if (puede('facturas')) {
    $tarjetas[] = ['Facturado este mes', number_format((float)escalar('SELECT COALESCE(SUM(total),0) FROM facturas WHERE estado!="anulada" AND strftime("%Y-%m",fecha)=strftime("%Y-%m","now","localtime")'), 2, ',', '.') . ' €', 'historial', url_tabla('facturas'), ''];
    $tarjetas[] = ['Pendiente de cobro', number_format((float)escalar('SELECT COALESCE(SUM(total),0) FROM facturas WHERE estado="pendiente"'), 2, ',', '.') . ' €', 'mensajes', url_tabla('facturas', ['q' => 'pendiente']), ''];
}
?>
<div class="tarjetas">
<?php foreach ($tarjetas as [$t, $v, $i, $u, $c]) echo '<a class="caja tarjeta ' . $c . '" href="' . h($u) . '">' . icono($i, 'ico ico-grande') . '<span class="tarjeta-num">' . h($v) . '</span><span class="tarjeta-txt">' . h($t) . '</span></a>'; ?>
</div>
<div class="rejilla-2">
<?php if (puede('citas')) {
    $d = []; for ($i = 5; $i >= 0; $i--) $d[date('Y-m', strtotime("first day of -$i month"))] = 0;
    foreach (consulta('SELECT strftime("%Y-%m",fecha) AS m, COUNT(*) AS n FROM citas WHERE estado!="cancelada" GROUP BY m') as $f) if (isset($d[$f['m']])) $d[$f['m']] = (int)$f['n'];
    $dm = []; foreach ($d as $k => $n) $dm[$meses[substr($k, 5)]] = $n; ?>
  <div class="caja"><h2>Citas por mes</h2><?= grafica_barras($dm) ?></div>
<?php } if (puede('mascotas')) { $esp = array_column(consulta('SELECT especie, COUNT(*) AS n FROM mascotas GROUP BY especie ORDER BY n DESC'), 'n', 'especie'); ?>
  <div class="caja"><h2>Mascotas por especie</h2><?= grafica_donut($esp) ?></div>
<?php } ?>
</div>
<?php if (puede('citas')) {
    $prox = consulta('SELECT c.*, m.nombre AS mascota FROM citas c JOIN mascotas m ON m.id=c.mascota_id WHERE c.fecha>=:h AND c.estado!="cancelada" ORDER BY c.fecha, c.hora LIMIT 6', ['h' => $hoy]); ?>
<div class="caja"><h2>Próximas citas</h2>
<?php if (!$prox) echo '<p class="vacio">No hay citas programadas.</p>'; else { ?>
  <ul class="lista-citas">
  <?php foreach ($prox as $c) echo '<li><span class="cita-fecha">' . h(fecha_es($c['fecha'])) . ' · ' . h($c['hora']) . '</span> <strong>' . h($c['mascota']) . '</strong> — ' . h($c['motivo']) . ' <span class="insignia ' . insignia_clase($c['estado']) . '">' . h($c['estado']) . '</span></li>'; ?>
  </ul>
<?php } ?>
  <p><a class="enlace" href="?vista=calendario">Ver calendario completo →</a></p>
</div>
<?php } ?>
