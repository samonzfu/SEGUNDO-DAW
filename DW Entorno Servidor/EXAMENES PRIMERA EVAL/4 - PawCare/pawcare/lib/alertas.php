<?php
// Alertas: vacunas próximas/vencidas y productos con stock bajo
function vacunas_alerta(): array {
    return consulta('SELECT v.*, m.nombre AS mascota, m.id AS mid, (p.nombre||" "||p.apellidos) AS propietario, p.telefono
        FROM vacunas v JOIN mascotas m ON m.id=v.mascota_id JOIN propietarios p ON p.id=m.propietario_id
        WHERE v.proxima_dosis IS NOT NULL AND v.proxima_dosis<=date("now","localtime","+" || :d || " days")
          AND NOT EXISTS (SELECT 1 FROM vacunas v2 WHERE v2.mascota_id=v.mascota_id AND v2.nombre=v.nombre AND v2.fecha_aplicada>v.fecha_aplicada)
        ORDER BY v.proxima_dosis', ['d' => DIAS_AVISO_VACUNA]);
}
function stock_bajo(): array {
    return consulta('SELECT p.*, c.nombre AS categoria FROM productos p LEFT JOIN categorias c ON c.id=p.categoria_id
        WHERE p.stock_minimo>0 AND p.stock<=p.stock_minimo ORDER BY (p.stock*1.0/p.stock_minimo), p.nombre');
}
function num_alertas(): int {
    static $n = null;
    if ($n === null) $n = (puede('vacunas') ? count(vacunas_alerta()) : 0) + (puede('productos') ? count(stock_bajo()) : 0);
    return $n;
}
