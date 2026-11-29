"""Imagina
App web de Sara para generar imágenes a partir de texto con Stable Diffusion.
Arranque:  python3 app.py   ->  http://localhost:5000

Cambios respecto a la versión anterior (para que falle menos):
  - El modelo se precarga en segundo plano al arrancar (la primera imagen ya no se eterniza).
  - Las imágenes se generan en una cola con un único trabajador: la web consulta el progreso
    en lugar de esperar una petición HTTP larguísima que se corta.
  - Los errores habituales (sin memoria, sin conexión al descargar el modelo, filtro de seguridad
    que devuelve imagen negra) se explican en claro y, cuando se puede, se reintenta solo.
  - Validación estricta de datos, guardado atómico y galería tolerante a archivos rotos.
"""
import inspect
import json
import os
import queue
import random
import re
import threading
import time
import uuid

try:
    import torch
    from diffusers import StableDiffusionPipeline
    from flask import Flask, jsonify, render_template, request
except ImportError as e:  # pragma: no cover
    raise SystemExit(
        f"Falta una dependencia ({e.name}). Instálalas con:\n"
        "  pip3 install -r requirements.txt --break-system-packages"
    )

MODELO = "stable-diffusion-v1-5/stable-diffusion-v1-5"
BASE = os.path.dirname(os.path.abspath(__file__))
CARPETA = os.path.join(BASE, "static", "generadas")
TAMANOS = {"cuadrado": (512, 512), "vertical": (512, 768), "horizontal": (768, 512)}
MAX_PROMPT = 500
MAX_NEGATIVO = 300
MAX_COLA = 5
REINTENTOS_FILTRO = 3  # veces que se reintenta con otra semilla si sale una imagen negra
NOMBRE_VALIDO = re.compile(r"^\d{8}_\d{6}_[0-9a-f]{4}\.png$")

app = Flask(__name__)
os.makedirs(CARPETA, exist_ok=True)

# --- Dispositivo ---------------------------------------------------------------------------
if torch.cuda.is_available():
    dispositivo, motor = "cuda", "GPU (CUDA)"
elif getattr(torch.backends, "mps", None) and torch.backends.mps.is_available():
    dispositivo, motor = "mps", "Apple (MPS)"
else:
    dispositivo, motor = "cpu", "CPU"
tipo_dato = torch.float16 if dispositivo == "cuda" else torch.float32

# --- Modelo ----------------------------------------------------------------------------------
_pipe = None
_candado_modelo = threading.Lock()
_estado_modelo = {"estado": "cargando", "mensaje": "Cargando el modelo…"}


def explicar_error(e):
    """Convierte excepciones técnicas en mensajes que sirvan a quien usa la app."""
    texto = str(e)
    bajo = texto.lower()
    if "out of memory" in bajo or isinstance(e, MemoryError):
        return ("Te has quedado sin memoria. Prueba con el formato «Cuadrado», menos pasos "
                "o cierra otros programas que usen la GPU.")
    if any(p in bajo for p in ("connection", "max retries", "offline", "couldn't connect",
                               "name resolution", "timed out", "huggingface")):
        return ("No se pudo descargar el modelo. Comprueba tu conexión a internet. "
                "Solo hace falta la primera vez; después se guarda en tu equipo.")
    if "no space left" in bajo:
        return "No queda espacio en disco para guardar el modelo (ocupa varios GB)."
    return texto or e.__class__.__name__


def cargar_modelo():
    """Carga el modelo una sola vez. Si falla, la siguiente petición vuelve a intentarlo."""
    global _pipe
    with _candado_modelo:
        if _pipe is not None:
            return _pipe
        _estado_modelo.update(estado="cargando", mensaje="Cargando el modelo…")
        try:
            p = StableDiffusionPipeline.from_pretrained(
                MODELO, torch_dtype=tipo_dato, use_safetensors=True)
            p = p.to(dispositivo)
            p.set_progress_bar_config(disable=True)
            try:
                p.enable_attention_slicing()  # gasta menos memoria
            except Exception:  # noqa: BLE001
                pass
            _pipe = p
            _estado_modelo.update(estado="listo", mensaje="")
        except Exception as e:  # noqa: BLE001
            _estado_modelo.update(estado="error", mensaje=explicar_error(e))
            raise
        return _pipe


def precargar():
    try:
        cargar_modelo()
    except Exception as e:  # noqa: BLE001
        print("No se pudo cargar el modelo:", e)


# --- Trabajos --------------------------------------------------------------------------------
_trabajos = {}
_candado_trabajos = threading.Lock()
_cola = queue.Queue()


def limpiar_trabajos():
    limite = time.time() - 3600
    with _candado_trabajos:
        for id_ in [i for i, t in _trabajos.items()
                    if t["estado"] in ("listo", "error") and t["creado"] < limite]:
            del _trabajos[id_]


def numero(valor, defecto, minimo, maximo, tipo=float):
    """Convierte a número dentro de un rango; si no es válido, devuelve el valor por defecto."""
    try:
        n = tipo(valor)
    except (TypeError, ValueError):
        return defecto
    return max(minimo, min(n, maximo))


def guardar(imagen, meta_base):
    nombre = f"{time.strftime('%Y%m%d_%H%M%S')}_{uuid.uuid4().hex[:4]}"
    png, js = os.path.join(CARPETA, nombre + ".png"), os.path.join(CARPETA, nombre + ".json")
    imagen.save(png + ".tmp", format="PNG")
    os.replace(png + ".tmp", png)
    meta = dict(meta_base, archivo=nombre + ".png")
    with open(js + ".tmp", "w", encoding="utf-8") as f:
        json.dump(meta, f, ensure_ascii=False)
    os.replace(js + ".tmp", js)
    return meta


def generar_una(pipe, t, semilla):
    """Genera una imagen y devuelve (imagen, filtrada). 'filtrada' = salió negra por el filtro."""
    generador = torch.Generator(device="cpu" if dispositivo == "mps" else dispositivo)
    generador.manual_seed(semilla)

    def al_terminar_paso(_pipe, paso, _timestep, kwargs):
        t["paso"] = paso + 1
        return kwargs

    args = dict(prompt=t["prompt"], width=t["ancho"], height=t["alto"],
                num_inference_steps=t["pasos"], guidance_scale=t["guia"], generator=generador)
    if t["negativo"]:
        args["negative_prompt"] = t["negativo"]
    if "callback_on_step_end" in inspect.signature(pipe.__call__).parameters:
        args["callback_on_step_end"] = al_terminar_paso

    t["paso"] = 0
    res = pipe(**args)
    imagen = res.images[0]
    marcas = getattr(res, "nsfw_content_detected", None)
    filtrada = bool(marcas and marcas[0]) or imagen.getbbox() is None
    return imagen, filtrada


def ejecutar(t):
    try:
        t["estado"] = "cargando"
        pipe = cargar_modelo()
        t["estado"] = "generando"
        t0 = time.time()
        semilla = t["semilla"]
        intentos = 1 if t["semilla_fija"] else REINTENTOS_FILTRO
        for n in range(intentos):
            imagen, filtrada = generar_una(pipe, t, semilla)
            if not filtrada:
                break
            if n < intentos - 1:
                semilla = random.randint(0, 2**31 - 1)
        else:
            raise RuntimeError(
                "El filtro de seguridad del modelo bloqueó la imagen (a veces salta por error). "
                "Cambia un poco la descripción o prueba otra semilla.")
        segundos = round(time.time() - t0, 1)
        t["resultado"] = guardar(imagen, dict(
            prompt=t["prompt"], negativo=t["negativo"], pasos=t["pasos"], guia=t["guia"],
            semilla=semilla, formato=f"{t['ancho']}×{t['alto']}", segundos=segundos))
        t["estado"] = "listo"
    except Exception as e:  # noqa: BLE001
        t["error"] = explicar_error(e)
        t["estado"] = "error"
    finally:
        if dispositivo == "cuda":
            torch.cuda.empty_cache()


def trabajador():
    while True:
        id_ = _cola.get()
        with _candado_trabajos:
            t = _trabajos.get(id_)
        if t:
            ejecutar(t)


# --- Rutas -----------------------------------------------------------------------------------
@app.route("/")
def index():
    return render_template("index.html", motor=motor, es_cpu=dispositivo == "cpu")


@app.route("/api/modelo")
def modelo():
    return jsonify(motor=motor, **_estado_modelo)


@app.route("/api/generar", methods=["POST"])
def generar():
    datos = request.get_json(silent=True)
    if not isinstance(datos, dict):
        return jsonify(error="La petición no es válida. Recarga la página e inténtalo de nuevo."), 400
    prompt = str(datos.get("prompt") or "").strip()
    if not prompt:
        return jsonify(error="Escribe una descripción para generar la imagen."), 400
    if len(prompt) > MAX_PROMPT:
        return jsonify(error=f"La descripción es demasiado larga (máximo {MAX_PROMPT} caracteres)."), 400
    negativo = str(datos.get("negativo") or "").strip()[:MAX_NEGATIVO]

    ancho, alto = TAMANOS.get(datos.get("formato"), TAMANOS["cuadrado"])
    texto_semilla = str(datos.get("semilla") or "").strip()
    semilla_fija = texto_semilla.isdigit()
    semilla = min(int(texto_semilla), 2**31 - 1) if semilla_fija else random.randint(0, 2**31 - 1)

    limpiar_trabajos()
    with _candado_trabajos:
        pendientes = sum(1 for t in _trabajos.values() if t["estado"] in ("en_cola", "cargando", "generando"))
        if pendientes > MAX_COLA:
            return jsonify(error="Hay demasiadas imágenes en espera. Espera a que terminen."), 429
        id_ = uuid.uuid4().hex[:12]
        _trabajos[id_] = dict(
            id=id_, estado="en_cola", creado=time.time(), paso=0, error=None, resultado=None,
            prompt=prompt, negativo=negativo, ancho=ancho, alto=alto,
            pasos=numero(datos.get("pasos"), 30, 10, 60, int),
            guia=round(numero(datos.get("guia"), 7.5, 1.0, 15.0, float), 1),
            semilla=semilla, semilla_fija=semilla_fija)
    _cola.put(id_)
    return jsonify(id=id_), 202


@app.route("/api/estado/<id_>")
def estado(id_):
    with _candado_trabajos:
        t = _trabajos.get(id_)
        if not t:
            return jsonify(error="Ese trabajo ya no existe. Genera la imagen de nuevo."), 404
        posicion = 0
        if t["estado"] == "en_cola":
            posicion = 1 + sum(1 for o in _trabajos.values()
                               if o["estado"] in ("cargando", "generando")
                               or (o["estado"] == "en_cola" and o["creado"] < t["creado"]))
        return jsonify(estado=t["estado"], paso=t["paso"], pasos=t["pasos"], posicion=posicion,
                       resultado=t["resultado"], error=t["error"], modelo=_estado_modelo["estado"])


@app.route("/api/galeria")
def galeria():
    items = []
    for f in sorted(os.listdir(CARPETA), reverse=True):
        if not f.endswith(".json") or f.endswith(".tmp"):
            continue
        try:
            with open(os.path.join(CARPETA, f), encoding="utf-8") as fh:
                meta = json.load(fh)
            if NOMBRE_VALIDO.match(meta.get("archivo", "")) and os.path.exists(
                    os.path.join(CARPETA, meta["archivo"])):
                items.append(meta)
        except (OSError, ValueError):
            continue  # archivo roto: se ignora
        if len(items) >= 48:
            break
    return jsonify(items)


@app.route("/api/galeria/<archivo>", methods=["DELETE"])
def borrar(archivo):
    if not NOMBRE_VALIDO.match(archivo):
        return jsonify(error="Nombre de archivo no válido."), 400
    base = os.path.join(CARPETA, archivo[:-4])
    for ext in (".png", ".json"):
        try:
            os.remove(base + ext)
        except FileNotFoundError:
            pass
        except OSError as e:
            return jsonify(error=f"No se pudo borrar: {e}"), 500
    return jsonify(ok=True)


@app.errorhandler(404)
@app.errorhandler(405)
@app.errorhandler(500)
def error_api(e):
    if request.path.startswith("/api/"):
        return jsonify(error="Error inesperado del servidor."), getattr(e, "code", 500)
    return e


threading.Thread(target=trabajador, daemon=True).start()

if __name__ == "__main__":
    threading.Thread(target=precargar, daemon=True).start()
    app.run(host="127.0.0.1", port=5000, debug=False, threaded=True)
