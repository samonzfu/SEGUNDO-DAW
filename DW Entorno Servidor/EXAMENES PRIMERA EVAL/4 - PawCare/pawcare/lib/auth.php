<?php
// Compatibilidad: si la extensión mbstring no está activada, estas funciones la sustituyen
if (!function_exists('mb_strlen'))  { function mb_strlen($s) { return preg_match_all('/./us', (string)$s); } }
if (!function_exists('mb_substr'))  { function mb_substr($s, $a, $l = null) { preg_match_all('/./us', (string)$s, $m); return implode('', array_slice($m[0], $a, $l)); } }
if (!function_exists('mb_strtolower')) { function mb_strtolower($s) { return strtr(strtolower((string)$s), ['Á'=>'á','É'=>'é','Í'=>'í','Ó'=>'ó','Ú'=>'ú','Ñ'=>'ñ']); } }
// Sesión, permisos por rol y utilidades de seguridad
function iniciar_sesion(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
        session_start();
    }
}
function h($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function logueado(): bool { return !empty($_SESSION['llave']) && !empty($_SESSION['uid']); }
function rol(): int { return (int)($_SESSION['rol'] ?? 0); }
function nombre_rol(): string { return (string)(escalar('SELECT nombre FROM tipos_rol WHERE id=:r', ['r' => rol()]) ?? ''); }

/** Permisos del rol actual sobre una tabla (null = sin acceso). Es la LISTA BLANCA de tablas. */
function permisos(string $tabla): ?array {
    static $cache = [];
    if (array_key_exists($tabla, $cache)) return $cache[$tabla];
    $p = una('SELECT r.puede_crear, r.puede_editar, r.puede_borrar FROM roles r
              JOIN sqlite_master m ON m.type="table" AND m.name=r.tabla
              WHERE r.idrol=:r AND r.tabla=:t', ['r' => rol(), 't' => $tabla]);
    return $cache[$tabla] = $p ?: null;
}
function puede(string $tabla, string $accion = 'ver'): bool {
    $p = permisos($tabla);
    if (!$p) return false;
    return $accion === 'ver' ? true : (bool)$p['puede_' . $accion];
}
function tablas_del_rol(): array {
    return array_column(consulta('SELECT r.tabla FROM roles r JOIN sqlite_master m ON m.type="table" AND m.name=r.tabla
                                  WHERE r.idrol=:r ORDER BY r.id', ['r' => rol()]), 'tabla');
}
function prohibido(string $msg = 'No tienes permiso para realizar esta acción.'): void {
    http_response_code(403); exit('<p style="font-family:sans-serif;padding:2rem">' . h($msg) . ' <a href="index.php">Volver</a></p>');
}

// ---- CSRF ----
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'; }
function csrf_verificar(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400); exit('Petición no válida (token CSRF incorrecto). <a href="index.php">Volver</a>');
    }
}

// ---- Mensajes flash y registro de actividad ----
function flash(string $tipo, string $msg): void { $_SESSION['flash'] = [$tipo, $msg]; }
function registrar(string $accion, ?string $tabla = null, $id = null, ?string $detalle = null): void {
    ejecutar('INSERT INTO registro_actividad(fecha,usuario,accion,tabla,registro_id,detalle) VALUES(:f,:u,:a,:t,:i,:d)',
        ['f' => date('Y-m-d H:i:s'), 'u' => (string)($_SESSION['usuario'] ?? 'anónimo'), 'a' => $accion,
         't' => $tabla, 'i' => $id === null ? null : (string)$id, 'd' => $detalle]);
}
