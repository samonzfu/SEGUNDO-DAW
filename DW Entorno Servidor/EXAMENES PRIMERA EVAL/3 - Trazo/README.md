# Trazo | artistas

Red social profesional para artistas y creativos (antes «samonzfu | red»). Mantiene todas las funcionalidades anteriores: perfiles públicos/privados, registro, conexiones, feed con scroll infinito, comentarios y panel administrativo.

## Instalación
1. Hacer copia de seguridad de `red.db`.
2. Copiar `front/` y `admin/index.php` sobre el proyecto existente, conservando `red.db`.
3. Ejecutar **una sola vez** las migraciones que falten, en orden: `002_perfiles_publicos.sql` (solo si no existe la columna `perfil_publico`), `003_me_gusta.sql` (idempotente) y `004_medios.sql` (añade la columna `publicaciones.medio`; falla si se ejecuta dos veces). Ejemplo: `sqlite3 red.db < migraciones/004_medios.sql`.
   Para subir vídeos, PHP debe permitir archivos grandes. `front/.user.ini` lo configura en PHP-FPM/FastCGI; con el servidor integrado usa: `php -d upload_max_filesize=60M -d post_max_size=64M -S localhost:8000`.
   La carpeta `front/uploads/` debe poder escribirla el servidor web.
4. Abrir `/front/index.html`.

El `red.db` incluido en este paquete ya tiene aplicadas las migraciones 001 a 004.

## Novedades

### Publicaciones
Las personas autenticadas pueden crear publicaciones desde el formulario «Comparte tu trabajo» (acción `publicar` de `front/api.php`) con texto, enlaces (las URL `http(s)` se muestran como enlaces clicables) y, opcionalmente, **una foto o un vídeo**. Opcionalmente se elige una **disciplina artística**, que se guarda con el mismo formato que ya usaban las publicaciones existentes (`[Disciplina] texto`) y se muestra como etiqueta. Las publicaciones nuevas siguen las mismas reglas de visibilidad que el resto: las ven su autor y sus conexiones (y los visitantes anónimos si el perfil es público).

### Fotos y vídeos
El archivo se envía con el formulario (`multipart/form-data`, campo `medio`) y se guarda en `front/uploads/` con un nombre aleatorio; en la tabla solo se guarda el nombre (`publicaciones.medio`). El servidor comprueba el **tipo real** del archivo (no la extensión que envía el navegador) y solo admite JPG, PNG, WebP, GIF (máx. 10 MB) y MP4, WebM (máx. 50 MB). La extensión guardada sale de ese tipo, y `uploads/.htaccess` desactiva PHP en la carpeta. Las imágenes se pueden ampliar con un clic. Si borras una publicación desde el panel admin, su archivo queda en `uploads/` (se puede eliminar a mano).

### Me gusta
Cada publicación muestra un botón «Me gusta (N)» (acción `megusta`). Reutiliza la tabla `reacciones` ya existente con `tipo = 'me_gusta'`: pulsar da o quita el me gusta. La migración `003_me_gusta.sql` añade un índice único para que nadie pueda dar dos veces me gusta a la misma publicación. Los visitantes anónimos ven el contador pero necesitan iniciar sesión para votar.

### Comentarios
Se mantiene el sistema de comentarios existente (leer y añadir), con el placeholder adaptado.

## Identidad
Nuevo nombre **Trazo** y nuevo logo (`front/logo.svg`: un trazo de pincel con una gota de pintura). Se conserva el color de marca (`#A03B60`), que ahora forma un degradado con rosa y naranja cálido. Diseño renovado: variables CSS, modo oscuro automático, cabecera translúcida, avatares con iniciales, tarjetas con medios a sangre y adaptación móvil. Textos, etiquetas y placeholders adaptados al contexto artístico; el panel admin pasa a llamarse «Trazo Admin».

## Registro público de nuevos usuarios

El formulario «Únete a la comunidad artística» crea cuentas en `personas` mediante `front/api.php?accion=registro`. Requiere haber aplicado la migración `002_perfiles_publicos.sql`. Las contraseñas se almacenan con `password_hash`, se comprueba la unicidad de usuario y correo, y se inicia sesión tras registrarse. El portafolio es privado por defecto; puede hacerse público marcando la casilla de registro o desde el perfil.

Para un despliegue abierto a Internet, añadir verificación de correo electrónico, limitación de intentos por IP y protección antispam/CAPTCHA antes de permitir registros masivos.
