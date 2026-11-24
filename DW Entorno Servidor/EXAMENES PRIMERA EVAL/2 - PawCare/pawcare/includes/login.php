<div class="login-pantalla">
  <div class="login-caja">
    <img class="login-logo" src="assets/logos/pawcare-logo-principal.svg" alt="PawCare">
    <p class="login-lema">Cuida lo que más te importa</p>
    <?php if (isset($_GET['error'])) { ?><div class="aviso aviso-error" role="alert"><?= $_GET['error'] === '2' ? 'Demasiados intentos. Espera un minuto y vuelve a probar.' : 'Usuario o contraseña incorrectos.' ?></div><?php } ?>
    <form class="caja" method="POST" action="login.php">
      <?= csrf_campo() ?>
      <div class="campo"><label for="usuario">Usuario</label><input id="usuario" type="text" name="usuario" autocomplete="username" required autofocus></div>
      <div class="campo"><label for="contrasena">Contraseña</label><input id="contrasena" type="password" name="contrasena" autocomplete="current-password" required></div>
      <input class="boton boton-primario boton-login" type="submit" value="Acceder">
    </form>
    <p class="login-ayuda">Demo: <code>admin</code>/<code>admin</code> · <code>vet</code>/<code>vet123</code> · <code>recepcion</code>/<code>recepcion123</code></p>
  </div>
</div>
