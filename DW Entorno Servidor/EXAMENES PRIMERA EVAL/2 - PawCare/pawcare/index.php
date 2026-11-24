<?php
// Enrutador único: login si no hay sesión; si la hay, panel con vistas (inicio, calendario, alertas, ficha, búsqueda) o CRUD de una tabla
require __DIR__ . '/config.php'; require __DIR__ . '/lib/db.php'; require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/esquema.php'; require __DIR__ . '/lib/crud.php'; require __DIR__ . '/lib/alertas.php'; require __DIR__ . '/lib/graficos.php';
iniciar_sesion();

if (!logueado()) { $titulo_pagina = 'Acceso'; include 'includes/principio.php'; include 'includes/login.php'; include 'includes/final.php'; exit(); }

$vista = (string)($_GET['vista'] ?? ''); $tabla = (string)($_GET['tabla'] ?? ''); $accion = (string)($_GET['accion'] ?? 'listar');
if ($vista === '' && $tabla === '') $vista = 'inicio';
function url_tabla(string $t, array $p = []): string { return '?' . http_build_query(['tabla' => $t] + array_filter($p, fn($v) => $v !== '' && $v !== null)); }
$errores = []; $cols = []; $pk = null; $fks = [];

if ($tabla !== '') {                                   // todo acceso a una tabla pasa por la lista blanca de permisos
    if (!puede($tabla)) { $vista = 'sin_acceso'; }
    else { $cols = columnas($tabla); $pk = clave_primaria($cols); $fks = claves_foraneas($tabla); if (!$pk) $vista = 'sin_acceso'; }
}

if ($vista !== 'sin_acceso' && $tabla !== '' && in_array($accion, ['nuevo', 'editar'], true) && !puede($tabla, $accion === 'nuevo' ? 'crear' : 'editar')) prohibido();   // antes de pintar nada

// ---- Acciones POST (borrar / guardar) antes de pintar nada, para poder redirigir ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tabla !== '' && $vista !== 'sin_acceso') {
    csrf_verificar();
    $volver = url_tabla($tabla, array_intersect_key($_POST, array_flip(['q', 'orden', 'dir', 'pagina'])));
    if (($_POST['accion'] ?? '') === 'eliminar') {
        if (!puede($tabla, 'borrar')) prohibido();
        $m = crud_borrar($tabla, $pk, (string)($_POST['id'] ?? ''));
        $m === '' ? flash('ok', 'Registro eliminado correctamente.') : flash('error', $m);
        header('Location: ' . $volver); exit();
    }
    if (isset($_POST['guardar'])) {
        $editar = $accion === 'editar';
        if (!puede($tabla, $editar ? 'editar' : 'crear')) prohibido();
        [$errores, , $idg] = crud_guardar($tabla, $cols, $pk, $_POST, $editar ? (string)($_GET['id'] ?? '') : null);
        if (!$errores) { flash('ok', $editar ? 'Registro actualizado correctamente.' : 'Registro creado correctamente.'); header('Location: ' . url_tabla($tabla)); exit(); }
    }
}

function titulo_pagina(string $h1, string $sub, string $botones = ''): void {
    echo '<div class="titulo-pagina"><div><h1>' . h($h1) . '</h1><p>' . h($sub) . '</p></div><div class="titulo-botones">' . $botones . '</div></div>';
}
$titulo_pagina = $tabla !== '' ? nombre_tabla($tabla) : ucfirst($vista);
include 'includes/principio.php';
?>
<a class="saltar" href="#contenido">Saltar al contenido</a>
<header>
  <a class="marca" href="index.php" aria-label="PawCare · inicio">
    <img class="logo-cabecera" src="assets/logos/pawcare-logo-horizontal.svg" alt="PawCare">
    <span class="marca-sub">Panel de gestión</span>
  </a>
  <?php if (puede('mascotas')) { ?>
  <form class="buscador-global" action="index.php" method="get" role="search">
    <input type="hidden" name="vista" value="buscar">
    <?= icono('busqueda') ?>
    <input type="search" name="q" placeholder="Buscar mascota, chip o propietario…" aria-label="Buscar por nombre o chip" value="<?= h($vista === 'buscar' ? ($_GET['q'] ?? '') : '') ?>">
  </form>
  <?php } ?>
  <div class="usuario">
    <button type="button" class="tema-boton" id="tema-boton" aria-label="Cambiar entre modo claro y oscuro" title="Modo claro / oscuro">◐</button>
    <span class="usuario-datos"><strong><?= h($_SESSION['nombre'] ?? 'Usuario') ?></strong><small><?= h(nombre_rol()) ?></small></span>
    <a class="boton boton-secundario boton-pequeno" href="matarsesion.php">Cerrar sesión</a>
  </div>
</header>
<main>
  <nav aria-label="Navegación principal">
    <?php include 'includes/navegacion.php'; ?>
  </nav>
  <section id="contenido">
    <?php
      if (!empty($_SESSION['flash'])) { [$ft, $fm] = $_SESSION['flash']; unset($_SESSION['flash']); echo '<div class="aviso aviso-' . h($ft) . '" role="status">' . h($fm) . '</div>'; }
      if ($vista === 'sin_acceso') { titulo_pagina('Sin acceso', 'Tu rol no puede ver esta sección.'); echo '<div class="caja"><p>No tienes permiso para acceder a esta tabla.</p></div>'; }
      elseif ($vista === 'inicio')     include 'includes/inicio.php';
      elseif ($vista === 'calendario' && puede('citas')) include 'includes/calendario.php';
      elseif ($vista === 'alertas')    include 'includes/alertas.php';
      elseif ($vista === 'ficha' && puede('mascotas')) include 'includes/ficha.php';
      elseif ($vista === 'buscar' && puede('mascotas')) include 'includes/buscar.php';
      elseif ($tabla !== '') {
          $p = permisos($tabla); $info = TABLAS_INFO[$tabla][2] ?? 'Gestiona los registros de ' . $tabla . '.';
          if ($accion === 'nuevo' || $accion === 'editar') {
              if (!puede($tabla, $accion === 'nuevo' ? 'crear' : 'editar')) prohibido();
              titulo_pagina(nombre_tabla($tabla), $info, '<a class="boton boton-secundario" href="' . h(url_tabla($tabla)) . '">← Volver al listado</a>');
              include 'includes/formulario.php';
          } else {
              $btn = ($p['puede_crear'] ? '<a class="boton boton-primario" href="' . h(url_tabla($tabla, ['accion' => 'nuevo'])) . '">+ Añadir nuevo</a>' : '');
              titulo_pagina(nombre_tabla($tabla), $info, $btn);
              include 'includes/tabla.php';
          }
      } else { titulo_pagina('No encontrado', 'Esa sección no existe o no tienes acceso.'); }
    ?>
  </section>
</main>
<?php include 'includes/final.php'; ?>
