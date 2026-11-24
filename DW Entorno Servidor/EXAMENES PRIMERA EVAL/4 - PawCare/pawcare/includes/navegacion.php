<?php
// Menú lateral: secciones fijas + tablas permitidas para el rol (leídas de la tabla roles)
$activo = fn(bool $c) => $c ? ' activo' : '';
echo '<div class="nav-titulo">Panel</div>';
echo '<a class="nav-link' . $activo($vista === 'inicio') . '" href="index.php">' . icono('inicio') . 'Inicio</a>';
if (puede('citas')) echo '<a class="nav-link' . $activo($vista === 'calendario') . '" href="?vista=calendario">' . icono('citas') . 'Calendario</a>';
if (puede('vacunas') || puede('productos')) {
    $n = num_alertas();
    echo '<a class="nav-link' . $activo($vista === 'alertas') . '" href="?vista=alertas">' . icono('llamadas') . 'Alertas' . ($n ? '<span class="nav-badge" aria-label="' . $n . ' alertas">' . $n . '</span>' : '') . '</a>';
}
echo '<div class="nav-titulo">Gestión</div>';
foreach (tablas_del_rol() as $t)
    echo '<a class="nav-link' . $activo($tabla === $t) . '" href="' . h(url_tabla($t)) . '">' . icono(TABLAS_INFO[$t][1] ?? 'ajustes') . h(nombre_tabla($t)) . '</a>';
