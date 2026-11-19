<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Clases/modelo.php';
require_once __DIR__ . '/Clases/controlador.php';
$modelo = new SamonzfuModelo($config['basededatos']);
$controlador = new SamonzfuControlador($modelo);
$controlador->logout();
header('Location:index.php');
exit();
