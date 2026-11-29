# Trazo | artistas

Red social profesional para artistas y creativos (antes «samonzfu | red»). Mantiene todas las funcionalidades anteriores: perfiles públicos/privados, registro, conexiones, feed con scroll infinito, comentarios y panel administrativo.

## Instalación
1. Hacer copia de seguridad de `red.db`.
2. Copiar `front/` y `admin/index.php` sobre el proyecto existente, conservando `red.db`.
3. Ejecutar **una sola vez** las migraciones que falten, en orden: `002_perfiles_publicos.sql` (solo si no existe la columna `perfil_publico`), `003_me_gusta.sql` (idempotente) y `004_medios.sql` (añade `publicaciones.medio`) y `005_perfiles_artistas.sql` (añade `avatar`, `banner`, `bio`, `disciplina` y `web` a `personas`). La 004 y la 005 fallan si se ejecutan dos veces. Ejemplo: `sqlite3 red.db < migraciones/005_perfiles_artistas.sql`.
   Para subir vídeos, PHP debe permitir archivos grandes. `front/.user.ini` lo configura en PHP-FPM/FastCGI; con el servidor integrado usa: `php -d upload_max_filesize=60M -d post_max_size=64M -S localhost:8000`.
   La carpeta `front/uploads/` debe poder escribirla el servidor web.
4. Abrir `/front/index.html`.

El `red.db` incluido en este paquete ya tiene aplicadas las migraciones 001 a 005.

## Novedades

### Publicaciones
Las personas autenticadas pueden crear publicaciones desde el formulario «Comparte tu trabajo» (acción `publicar` de `front/api.php`) con texto, enlaces (las URL `http(s)` se muestran como enlaces clicables) y, opcionalmente, **una foto o un vídeo**. Opcionalmente se elige una **disciplina artística**, que se guarda con el mismo formato que ya usaban las publicaciones existentes (`[Disciplina] texto`) y se muestra como etiqueta. Las publicaciones nuevas siguen las mismas reglas de visibilidad que el resto: las ven su autor y sus conexiones (y los visitantes anónimos si el perfil es público).

### Fotos y vídeos
El archivo se envía con el formulario (`multipart/form-data`, campo `medio`) y se guarda en `front/uploads/` con un nombre aleatorio; en la tabla solo se guarda el nombre (`publicaciones.medio`). El servidor comprueba el **tipo real** del archivo (no la extensión que envía el navegador) y solo admite JPG, PNG, WebP, GIF (máx. 10 MB) y MP4, WebM (máx. 50 MB). La extensión guardada sale de ese tipo, y `uploads/.htaccess` desactiva PHP en la carpeta. Las imágenes se pueden ampliar con un clic. Si borras una publicación desde el panel admin, su archivo queda en `uploads/` (se puede eliminar a mano).

### Seguir y feed «Siguiendo»
Seguir a un artista reutiliza la tabla `conexiones` ya existente: una fila `origen → destino` significa «origen sigue a destino» (el botón «Conectar» pasa a ser «Seguir»; la acción `conectar` sigue funcionando y `seguir` es su alias). Nueva acción `dejar_de_seguir`. El feed tiene dos pestañas: **Tu red** (como antes: tus publicaciones y las de tus conexiones) y **Siguiendo** (`?accion=publicaciones&vista=siguiendo`: solo publicaciones de los artistas a los que sigues). En el panel lateral los artistas que sigues aparecen primero. La visibilidad de publicaciones, comentarios y me gusta no cambia: sigue siendo bidireccional, así que dejar de seguir a alguien que también te sigue no oculta sus publicaciones de «Tu red».

### Perfil editable
Desde «Editar perfil» (tarjeta lateral o ficha propia) se cambian nombre, apellidos, disciplina principal, biografía (300 caracteres), enlace al portafolio (`http(s)`), **foto de perfil** y **banner**. Las imágenes se recortan y redimensionan en el navegador (foto 512×512, banner 1500×500, JPEG) antes de subirse, se validan en el servidor por su tipo real (máx. 5 MB) y se guardan en `front/uploads/`; al cambiarlas o quitarlas se borra el archivo anterior. Acción `perfil_editar`. El correo y el usuario no son editables desde aquí.
Al pulsar el nombre o la foto de cualquier artista (feed, comentarios o panel) se abre su **ficha** (acción `artista`): banner, foto, disciplina, biografía, enlace, contadores y botón Seguir. Los perfiles privados que no son tuyos ni de tus conexiones solo muestran nombre y usuario.

### Modo claro / oscuro
Botón con sol/luna en la cabecera. El **modo oscuro es el predeterminado** (aunque el sistema esté en claro) y la elección se recuerda en el navegador (`localStorage`, clave `tema`). Los colores son variables CSS en `estilo.css`: `:root` define el oscuro y `:root[data-tema=claro]` el claro. Un pequeño script en el `<head>` aplica el tema antes de pintar para evitar parpadeos.

### Eliminar publicaciones y comentarios
Cada persona ve una papelera en sus propias publicaciones y una ✕ en sus propios comentarios, con un diálogo de confirmación. Acciones `eliminar_publicacion` y `eliminar_comentario` en `front/api.php`: el servidor comprueba que el autor es quien está autenticado (403 si no). Al borrar una publicación se eliminan también sus comentarios y reacciones (la tabla `reacciones` no tiene `ON DELETE CASCADE`, por eso se borran explícitamente dentro de una transacción) y su archivo de `uploads/`. Los comentarios solo los puede borrar su autor.

### Trabajos en el perfil
La ficha de un artista (y «Mi portafolio» en tu tarjeta) incluye una cuadrícula con sus **fotos y vídeos publicados** (acción `trabajos`, de 12 en 12 con «Ver más»). Al pulsar uno se amplía en un visor (foto) o se reproduce (vídeo). Los trabajos los ve quien puede ver el perfil: el propio artista, sus conexiones y cualquiera si el portafolio es público; en perfiles privados ajenos no se muestran. Las publicaciones solo de texto no aparecen en esta cuadrícula. Esta fase no requiere migraciones nuevas.

### Me gusta
Cada publicación muestra un botón «Me gusta (N)» (acción `megusta`). Reutiliza la tabla `reacciones` ya existente con `tipo = 'me_gusta'`: pulsar da o quita el me gusta. La migración `003_me_gusta.sql` añade un índice único para que nadie pueda dar dos veces me gusta a la misma publicación. Los visitantes anónimos ven el contador pero necesitan iniciar sesión para votar.

### Comentarios
Se mantiene el sistema de comentarios existente (leer y añadir), con el placeholder adaptado.

## Identidad
Nuevo nombre **Trazo** y nuevo logo (`front/logo.svg`: un trazo de pincel con una gota de pintura). Se conserva el color de marca (`#A03B60`), que ahora forma un degradado con rosa y naranja cálido. Diseño renovado: variables CSS, modo oscuro automático, cabecera translúcida, avatares con iniciales, tarjetas con medios a sangre y adaptación móvil. Textos, etiquetas y placeholders adaptados al contexto artístico; el panel admin pasa a llamarse «Trazo Admin».

## Registro público de nuevos usuarios

El formulario «Únete a la comunidad artística» crea cuentas en `personas` mediante `front/api.php?accion=registro`. Requiere haber aplicado la migración `002_perfiles_publicos.sql`. Las contraseñas se almacenan con `password_hash`, se comprueba la unicidad de usuario y correo, y se inicia sesión tras registrarse. El portafolio es privado por defecto; puede hacerse público marcando la casilla de registro o desde el perfil.

Para un despliegue abierto a Internet, añadir verificación de correo electrónico, limitación de intentos por IP y protección antispam/CAPTCHA antes de permitir registros masivos.
