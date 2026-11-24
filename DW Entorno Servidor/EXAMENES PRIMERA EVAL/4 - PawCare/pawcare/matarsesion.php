<?php
// Cierra la sesión: vacía $_SESSION, borra la cookie de sesión, destruye la sesión y borra la cookie heredada "llave"
require __DIR__ . '/config.php'; require __DIR__ . '/lib/db.php'; require __DIR__ . '/lib/auth.php';
iniciar_sesion();
if (logueado()) registrar('logout');
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
setcookie('llave', '', time() - 3600, '/');
header('Location: index.php');
exit();
