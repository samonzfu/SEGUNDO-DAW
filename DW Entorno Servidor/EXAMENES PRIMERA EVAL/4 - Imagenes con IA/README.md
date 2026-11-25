# samonzfu | imágenes IA

App web de **Sara** para generar imágenes a partir de texto con Stable Diffusion v1.5.
Es la versión con interfaz del script `002-difusores.py` del curso (IA para imágenes).

## Cómo ponerla en marcha
1. `pip3 install -r requirements.txt --break-system-packages`
2. `python3 app.py`
3. Abre http://localhost:5000

La primera generación descarga y carga el modelo (varios GB), así que tarda. Después es mucho más rápido.
Con una GPU NVIDIA (CUDA) tarda segundos; solo con CPU puede tardar varios minutos por imagen.

## Cómo funciona
- `app.py` (Flask): carga el modelo la primera vez, recibe la descripción en `/api/generar`, guarda el PNG
  y un `.json` con los datos en `static/generadas/`, y lista las últimas 24 en `/api/galeria`.
- `templates/index.html`, `static/style.css`, `static/app.js`: interfaz con los colores corporativos
  (#A03B60, #893e5d, #aa597a, #3a1630), modo claro/oscuro y galería.
- `generar_imagen.py`: el script original de consola, adaptado (`python3 generar_imagen.py "tu texto"`).

## Personalizar
- Logo: sustituye `static/logo.svg` por tu logo (o ponlo en la barra editando `templates/index.html`).
- Colores: variables al principio de `static/style.css`.
