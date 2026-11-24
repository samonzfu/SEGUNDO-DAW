<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= h(($titulo_pagina ?? '') !== '' ? $titulo_pagina . ' · PawCare' : 'PawCare') ?></title>
  <link rel="icon" href="assets/logos/pawcare-isotipo.svg" type="image/svg+xml">
  <script>try{var t=localStorage.getItem('pc-tema')||(matchMedia('(prefers-color-scheme: dark)').matches?'oscuro':'claro');document.documentElement.dataset.tema=t}catch(e){}</script>
  <link rel="stylesheet" href="css/pawcare-tokens.css">
  <link rel="stylesheet" href="css/pawcare.css">
</head>
<body>
