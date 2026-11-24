<?php
// Gráficas SVG generadas en el servidor (sin librerías externas: funcionan sin internet)
function grafica_barras(array $datos): string {   // [etiqueta => valor]
    if (!$datos) return '<p class="vacio">Sin datos todavía.</p>';
    $max = max(1, max($datos)); $n = count($datos); $w = 360; $h = 190; $base = 160; $ancho = $w / $n;
    $s = '<svg class="grafica" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Gráfica de barras">';
    $i = 0;
    foreach ($datos as $e => $v) {
        $alto = round(($v / $max) * 120); $x = $i * $ancho + $ancho * 0.2; $bw = $ancho * 0.6;
        $s .= '<rect class="barra" x="' . round($x, 1) . '" y="' . ($base - $alto) . '" width="' . round($bw, 1) . '" height="' . $alto . '" rx="8"><title>' . h("$e: $v") . '</title></rect>'
            . '<text class="gr-txt" x="' . round($x + $bw / 2, 1) . '" y="' . ($base - $alto - 6) . '" text-anchor="middle">' . (int)$v . '</text>'
            . '<text class="gr-txt gr-eti" x="' . round($x + $bw / 2, 1) . '" y="' . ($base + 18) . '" text-anchor="middle">' . h($e) . '</text>';
        $i++;
    }
    return $s . '<line class="gr-eje" x1="0" y1="' . $base . '" x2="' . $w . '" y2="' . $base . '"/></svg>';
}
function grafica_donut(array $datos): string {    // [etiqueta => valor]
    $tot = array_sum($datos); if (!$tot) return '<p class="vacio">Sin datos todavía.</p>';
    $cols = ['var(--pc-primary)', 'var(--pc-purple)', 'var(--pc-mint)', 'var(--pc-dark)', 'var(--pc-gray)'];
    $s = '<div class="donut-caja"><svg class="donut" viewBox="0 0 42 42" role="img" aria-label="Gráfica circular"><circle cx="21" cy="21" r="15.9155" fill="none" stroke="var(--pc-gray)" stroke-width="6"/>';
    $off = 25; $leyenda = ''; $i = 0;
    foreach ($datos as $e => $v) {
        $p = $v / $tot * 100; $c = $cols[$i % count($cols)];
        $s .= '<circle cx="21" cy="21" r="15.9155" fill="none" stroke="' . $c . '" stroke-width="6" stroke-dasharray="' . round($p, 2) . ' ' . round(100 - $p, 2) . '" stroke-dashoffset="' . round($off, 2) . '"><title>' . h("$e: $v") . '</title></circle>';
        $off -= $p; $leyenda .= '<li><i style="background:' . $c . '"></i>' . h(ucfirst($e)) . ' <b>' . (int)$v . '</b></li>'; $i++;
    }
    return $s . '<text x="21" y="22.5" text-anchor="middle" class="donut-num">' . (int)$tot . '</text></svg><ul class="leyenda">' . $leyenda . '</ul></div>';
}
