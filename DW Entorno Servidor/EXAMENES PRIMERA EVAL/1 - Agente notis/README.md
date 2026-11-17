# Sara · Notificaciones

## Qué es

Una web donde ves tus avisos, en el móvil o en el ordenador.
Un programa aparte (el **agente**) lee tu Gmail y, cuando una empresa pide alumnos de prácticas, te manda un aviso a la web.

## Cómo funciona (3 pasos)

1. El agente lee tu correo (`samonzfu2.0@gmail.com`).
2. Si una empresa pide alumnos, envía un aviso a la web.
3. Tú abres la web y ves el aviso.

La web se puede usar sola, sin el agente.

## Qué tienes que hacer

### Paso 1: poner la web en marcha (obligatorio)

1. Instala **XAMPP** y pulsa *Start* en **Apache**.
2. Copia la carpeta `sara-notificaciones` dentro de `C:\xampp\htdocs\`.
3. Abre en el navegador: <http://localhost/sara-notificaciones/>
4. Entra con usuario `sara` y contraseña `sara`.
5. Cambia la contraseña ya: pestaña **Perfil** (mínimo 12 caracteres).

Si da error: en XAMPP pulsa *Config* → *PHP (php.ini)* y comprueba que estas dos líneas NO empiezan por `;`:

```
extension=pdo_sqlite
extension=mbstring
```

Guarda y reinicia Apache. La base de datos se crea sola; no tienes que hacer nada más.

El botón con el círculo mitad claro y mitad oscuro cambia entre modo claro y oscuro.

### Paso 2: el agente de correo (opcional)

Necesitas:

- **Python 3**.
- **Ollama** con el modelo: `ollama pull granite4.1:8b`.
- Una **contraseña de aplicación de Google** (se crea en la seguridad de tu cuenta de Google; hace falta tener la verificación en dos pasos activada). No es tu contraseña normal.

Abre PowerShell dentro de la carpeta y ejecuta:

```
$env:IMAP_PASSWORD="tu-contraseña-de-aplicación"
$env:NOTIFICACIONES_PASSWORD="la-contraseña-nueva-que-pusiste-en-la-web"
python agente_practicas_damdaw.py
```

Se ejecuta una vez y termina. Cuando quieras revisar el correo, vuelve a lanzarlo.

### Paso 3: avisos con la app cerrada (opcional)

Solo hace falta si subes la web a internet con HTTPS. Necesitas Composer y unas claves VAPID:

1. En la carpeta de la web: `composer install --no-dev --optimize-autoloader`
2. Genera las claves una sola vez:
   `php -r 'require "vendor/autoload.php"; print_r(Minishlink\WebPush\VAPID::createVapidKeys());'`
3. Pon `VAPID_PUBLIC_KEY` y `VAPID_PRIVATE_KEY` en el entorno del servidor web (el correo de contacto ya va incluido).
4. Abre la web, entra y pulsa **Activar notificaciones en este dispositivo**.

## Qué hace cada archivo

| Archivo | Para qué sirve |
|---|---|
| `index.php` | La pantalla: login, bandeja de avisos y modo claro/oscuro |
| `api.php` | Recibe y entrega los avisos (login, enviar, listar...) |
| `config.php` | Crea la base de datos y el usuario `sara` |
| `push.php` | Manda los avisos al móvil con la app cerrada |
| `sw.js` | Hace que funcione como app instalada y muestre los avisos |
| `manifest.webmanifest` | Nombre, colores e iconos de la app instalada |
| `icon-192.png`, `icon-512.png` | Iconos de la app |
| `composer.json` | Lista la librería de avisos push (solo paso 3) |
| `agente_practicas_damdaw.py` | El agente que lee Gmail |
| `.htaccess` y `data/.htaccess` | Protegen los archivos privados y la base de datos |

## Importante

- Cambia la contraseña `sara` antes de usarla de verdad.
- No subas la carpeta `data/` a GitHub: ahí se guardan tus avisos.
- Si cambias la contraseña en la web, ponla también en `NOTIFICACIONES_PASSWORD` para el agente.
