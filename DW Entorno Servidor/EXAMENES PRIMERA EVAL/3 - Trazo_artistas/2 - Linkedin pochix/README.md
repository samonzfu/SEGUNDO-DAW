# Trazo | artistas

Red social profesional para artistas y creativos (antes «samonzfu | red»). Mantiene todas las funcionalidades anteriores: perfiles públicos/privados, registro, conexiones, feed con scroll infinito, comentarios y panel administrativo.

## Instalación
1. Hacer copia de seguridad de `red.db`.
2. Copiar `front/` y `admin/index.php` sobre el proyecto existente, conservando `red.db`.
3. Ejecutar **una sola vez** las migraciones que falten (la `003` es idempotente): `sqlite3 red.db < migraciones/003_me_gusta.sql` (o desde PHP/PDO SQLite). La `002_perfiles_publicos.sql` solo hay que ejecutarla si la base de datos aún no tiene la columna `perfil_publico`.
4. Abrir `/front/index.html`.

El `red.db` incluido en este paquete ya tiene aplicadas las migraciones 001, 002 y 003.

## Novedades

### Publicaciones
Las personas autenticadas pueden crear publicaciones desde el formulario «Comparte tu trabajo» (acción `publicar` de `front/api.php`). El proyecto solo almacena texto en `publicaciones.contenidos`, así que se soportan textos y enlaces (las URL `http(s)` se muestran como enlaces clicables). Opcionalmente se elige una **disciplina artística**, que se guarda con el mismo formato que ya usaban las publicaciones existentes (`[Disciplina] texto`) y se muestra como etiqueta. Las publicaciones nuevas siguen las mismas reglas de visibilidad que el resto: las ven su autor y sus conexiones (y los visitantes anónimos si el perfil es público).

### Me gusta
Cada publicación muestra un botón «Me gusta (N)» (acción `megusta`). Reutiliza la tabla `reacciones` ya existente con `tipo = 'me_gusta'`: pulsar da o quita el me gusta. La migración `003_me_gusta.sql` añade un índice único para que nadie pueda dar dos veces me gusta a la misma publicación. Los visitantes anónimos ven el contador pero necesitan iniciar sesión para votar.

### Comentarios
Se mantiene el sistema de comentarios existente (leer y añadir), con el placeholder adaptado.

## Identidad
Nuevo nombre **Trazo** y nuevo logo (`front/logo.svg`: un trazo de pincel con una gota de pintura). Se conserva la paleta de colores (`#A03B60`). Textos, etiquetas y placeholders adaptados al contexto artístico; el panel admin pasa a llamarse «Trazo Admin».

## Registro público de nuevos usuarios

El formulario «Únete a la comunidad artística» crea cuentas en `personas` mediante `front/api.php?accion=registro`. Requiere haber aplicado la migración `002_perfiles_publicos.sql`. Las contraseñas se almacenan con `password_hash`, se comprueba la unicidad de usuario y correo, y se inicia sesión tras registrarse. El portafolio es privado por defecto; puede hacerse público marcando la casilla de registro o desde el perfil.

Para un despliegue abierto a Internet, añadir verificación de correo electrónico, limitación de intentos por IP y protección antispam/CAPTCHA antes de permitir registros masivos.
