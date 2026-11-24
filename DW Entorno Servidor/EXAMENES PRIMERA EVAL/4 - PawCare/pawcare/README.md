# PawCare · gestión de clínica veterinaria (PHP + SQLite)

Aplicación inspirada en **ScarletRed**: conserva todas sus funcionalidades y añade las de una clínica veterinaria, con la identidad visual del kit PawCare.

## Cómo ejecutarla
1. Requisitos: PHP 8.0 o superior con la extensión `sqlite3` (viene activada en XAMPP).
2. XAMPP: copia la carpeta `pawcare` en `htdocs` y abre `http://localhost/pawcare/`.
   Sin XAMPP: `php -S localhost:8000` dentro de la carpeta y abre `http://localhost:8000`.
3. Usuarios de demostración: `admin`/`admin` (administrador), `vet`/`vet123` (veterinaria), `recepcion`/`recepcion123` (recepción).
4. Para regenerar los datos de demostración con fechas actuales, borra `bd/pawcare.db`: se crea sola al abrir la app.
5. Poppins se carga desde Google Fonts (necesita internet); sin conexión se usa la fuente sans-serif del sistema.

## Funcionalidades de ScarletRed que se mantienen
| Original | En PawCare |
|---|---|
| Login con usuario y contraseña, solo POST (`login.php` por GET redirige) | Igual; contraseñas con `password_hash`, y las cuentas antiguas en md5 se migran solas al entrar |
| `session_regenerate_id`, variables `llave`, `rol`, `nombre` | Igual (`llave` ahora es un valor aleatorio) y se añaden `uid` y `usuario` |
| Aviso «Usuario o contraseña incorrectos» (`?error=1`) | Igual, más un aviso de bloqueo temporal (`?error=2`) |
| Cerrar sesión (`matarsesion.php`: vacía sesión, borra cookies, destruye, redirige) | Igual |
| `index.php` decide entre login y panel | Igual |
| Cabecera con marca, nombre de usuario y «Cerrar sesión» | Igual, con logo SVG del kit y rol del usuario |
| Menú lateral generado desde la tabla `roles` | Igual (y ahora también protege el acceso, no solo el menú) |
| Título y descripción por tabla; botones «Añadir nuevo» y «← Volver al listado» | Igual |
| Listado con columnas detectadas por `PRAGMA table_info`, PK automática, columna «Acciones» | Igual |
| Alta (PK vacía = autoincremental), edición (PK de solo lectura), borrado con `confirm()` | Igual, con validación |
| Sentencias preparadas y salida con `htmlspecialchars` | Igual |
| Código modular en `includes/` | Igual (+ `lib/`) |
| Diseño con cabecera, menú, cajas, tablas, formularios, avisos y responsive (≤800 px) | Rediseñado con el kit PawCare, responsive |
| SQLite con 12 tablas de negocio + usuarios/roles, datos de demostración y `admin`/`admin` | 18 tablas adaptadas a veterinaria (ver abajo), datos de demostración y `admin`/`admin` |

**Correspondencia de tablas:** clientes → `propietarios` · empleados → `empleados` (veterinarios y personal) · categorías, proveedores, productos → igual (servicios, medicación, accesorios) · pedidos → `citas` · líneas de pedido → `lineas_cita` · facturas y pagos → igual · almacenes e inventario → farmacia y almacén · usuarios y roles → igual.

## Funcionalidades nuevas
- **Ficha de mascota** (`?vista=ficha&id=`): datos, propietario, historial clínico, vacunas y citas; con accesos rápidos para añadir entradas con la mascota ya seleccionada.
- **Historial clínico y vacunas** (tablas nuevas `historial_clinico` y `vacunas`).
- **Calendario de citas** mensual con navegación y estados por color.
- **Alertas:** vacunas vencidas o próximas (30 días) y productos con stock bajo; contador en el menú.
- **Búsqueda por chip o nombre** en la cabecera (también por raza, propietario y teléfono).
- **Panel de inicio** con tarjetas resumen, dos gráficas SVG (citas por mes y mascotas por especie) y próximas citas.
- **Tres roles** (administrador, veterinario/a, recepción) con **permisos por acción** (`puede_crear`, `puede_editar`, `puede_borrar`) editables desde la propia app.
- **Buscador, ordenación por columna y paginación** en todos los listados; el buscador también encuentra por el nombre del registro relacionado (p. ej. citas de «Luna»).
- **Desplegables para claves foráneas, tipos de campo adecuados** (fecha, hora, email, teléfono, número) y errores por campo.
- **Exportar a CSV** cada listado (UTF-8 con BOM, separador `;`, protegido contra inyección de fórmulas).
- **Registro de actividad:** quién creó, editó (con el cambio) o borró qué y cuándo; también accesos y exportaciones.
- **Modo claro/oscuro** que recuerda la elección.
- El total de cada cita se recalcula solo al cambiar sus líneas.

## Seguridad: fallos del original corregidos
| Problema en el original | Solución |
|---|---|
| La tabla de `?tabla=` iba directa al SQL y cualquier usuario podía abrir cualquier tabla por URL | Lista blanca: solo tablas con permiso en `roles` para el rol; ordenación y filtros validados contra las columnas reales |
| Borrado por GET | Borrado por POST con token CSRF; todos los formularios llevan token |
| md5 sin sal; al editar `usuarios` desde el CRUD la contraseña quedaba en claro | `password_hash` / `password_verify`; el CRUD cifra al guardar y, al editar, vacío = no cambiar |
| `llave` constante sin función | Valor aleatorio por sesión |
| Campos todos de texto, sin validación | Validación en servidor por tipo, claves foráneas y valores permitidos |
| Sin límite de intentos | Bloqueo de 60 s tras 5 fallos |
| Errores de clave foránea sin tratar | Mensajes claros («tiene registros relacionados») |

## Estructura
```
index.php            enrutador (login / panel / vistas / CRUD)
login.php            procesa el acceso        matarsesion.php   cierra sesión
exportar.php         CSV                      config.php        constantes
lib/                 db, auth (sesión, permisos, CSRF), esquema (introspección), crud, alertas, graficos
includes/            principio, final, login, navegacion, inicio, tabla, formulario, ficha, calendario, alertas, buscar
css/                 pawcare-tokens.css (kit, sin tocar) + pawcare.css
bd/                  esquema.sql, semilla.php, pawcare.db
assets/              logos e iconos SVG del kit
```

## Decisiones de diseño (por si te las preguntan)
- **CRUD genérico:** una plantilla sirve para las 18 tablas porque lee el esquema; por eso la seguridad se centraliza en `permisos()`.
- **Colores:** se usan solo los del kit. Se añaden verde/rojo/morado suaves para estados (éxito, aviso, información) porque la guía pide estados claros, y neutros derivados del gris oscuro para el modo oscuro.
- **Botones principales** usan el turquesa oscuro del kit (`#399F96`) para mejorar el contraste del texto blanco.
- **Gráficas en SVG generado en servidor:** sin librerías externas, funcionan sin internet.
- **SQLite:** sin servidor, fácil de entregar y de probar.
- Los datos (personas, chips, teléfonos) son ficticios.
