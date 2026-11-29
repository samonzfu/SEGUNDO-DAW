# Imagina

App web para generar imágenes a partir de texto con Stable Diffusion v1.5. Hecha por Sara Monzó.

## Cómo ponerla en marcha
1. `pip3 install -r requirements.txt --break-system-packages`
2. `python3 app.py`
3. Abre http://localhost:5000

El modelo se carga en segundo plano nada más arrancar (la primera vez descarga varios GB). En la barra superior
verás cuándo está listo. Con una GPU NVIDIA (CUDA) tarda segundos por imagen; en Mac usa MPS; solo con CPU puede
tardar minutos (la app baja los pasos por defecto a 20).

## Qué se ha mejorado para que falle menos
- Las imágenes se generan en una cola y la web consulta el progreso (paso X de Y), así no se corta por tiempo de espera.
- Si el filtro de seguridad del modelo devuelve una imagen negra (falsos positivos), se reintenta solo con otra semilla.
- Errores explicados en claro: sin memoria, sin conexión al descargar el modelo, sin espacio en disco.
- Si el servidor no responde un momento, la web reintenta antes de mostrar un error.
- Datos de entrada validados, guardado seguro de archivos y galería que ignora archivos rotos.
- Nuevo: campo «Evitar» (negative prompt), botón para eliminar imágenes y soporte para Mac (MPS).

## Estructura
- `app.py` (Flask): modelo, cola de trabajos y API (`/api/generar`, `/api/estado/<id>`, `/api/galeria`, `/api/modelo`).
- `templates/index.html`, `static/style.css`, `static/app.js`: interfaz con los colores corporativos
  (#A03B60, #893e5d, #aa597a, #3a1630), modo claro/oscuro y galería.
- `generar_imagen.py`: versión de consola (`python3 generar_imagen.py "tu texto"`).

## Personalizar
- Logo: `static/logo.svg`. Colores: variables al principio de `static/style.css`.
