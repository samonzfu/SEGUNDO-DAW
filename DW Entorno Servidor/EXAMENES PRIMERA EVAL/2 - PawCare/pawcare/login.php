<?php
// Procesa el formulario de acceso (solo POST)
require __DIR__ . '/config.php'; require __DIR__ . '/lib/db.php'; require __DIR__ . '/lib/auth.php';
iniciar_sesion();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit(); }
csrf_verificar();
if (time() < ($_SESSION['bloqueo_hasta'] ?? 0)) { header('Location: index.php?error=2'); exit(); }   // bloqueo temporal tras varios fallos

$usuario = trim((string)($_POST['usuario'] ?? '')); $pass = (string)($_POST['contrasena'] ?? '');
$fila = una('SELECT * FROM usuarios WHERE usuario=:u', ['u' => $usuario]);
$ok = false;
if ($fila) {
    $hash = $fila['contrasena'];
    if (password_verify($pass, $hash)) {
        $ok = true;
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) ejecutar('UPDATE usuarios SET contrasena=:h WHERE id=:i', ['h' => password_hash($pass, PASSWORD_DEFAULT), 'i' => $fila['id']]);
    } elseif (preg_match('/^[a-f0-9]{32}$/', $hash) && hash_equals($hash, md5($pass))) {   // cuenta heredada de la app original (md5): se migra sola
        $ok = true;
        ejecutar('UPDATE usuarios SET contrasena=:h WHERE id=:i', ['h' => password_hash($pass, PASSWORD_DEFAULT), 'i' => $fila['id']]);
    }
} else { password_verify($pass, '$2y$10$usesomesillystringforsalt.invalidhashinvalidhashinvalidha'); }   // iguala tiempos de respuesta

if ($ok) {
    session_regenerate_id(true);
    $_SESSION['llave'] = bin2hex(random_bytes(16));
    $_SESSION['uid'] = (int)$fila['id']; $_SESSION['rol'] = (int)$fila['rol'];
    $_SESSION['nombre'] = $fila['nombre']; $_SESSION['usuario'] = $fila['usuario'];
    unset($_SESSION['intentos'], $_SESSION['bloqueo_hasta']);
    registrar('login');
    header('Location: index.php');
} else {
    $_SESSION['intentos'] = ($_SESSION['intentos'] ?? 0) + 1;
    registrar('login_fallido', null, null, 'usuario: ' . mb_substr($usuario, 0, 40));
    if ($_SESSION['intentos'] >= MAX_INTENTOS_LOGIN) { $_SESSION['bloqueo_hasta'] = time() + 60; $_SESSION['intentos'] = 0; header('Location: index.php?error=2'); }
    else header('Location: index.php?error=1');
}
exit();
