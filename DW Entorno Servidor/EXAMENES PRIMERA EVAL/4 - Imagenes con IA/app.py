"""samonzfu | imágenes IA
App web de Sara para generar imágenes a partir de texto con Stable Diffusion.
Arranque:  python3 app.py   ->  http://localhost:5000
"""
import json
import os
import random
import threading
import time

import torch
from diffusers import StableDiffusionPipeline
from flask import Flask, jsonify, render_template, request

MODELO = "stable-diffusion-v1-5/stable-diffusion-v1-5"
CARPETA = os.path.join(os.path.dirname(__file__), "static", "generadas")
TAMANOS = {"cuadrado": (512, 512), "vertical": (512, 768), "horizontal": (768, 512)}

app = Flask(__name__)
os.makedirs(CARPETA, exist_ok=True)

usar_gpu = torch.cuda.is_available()
dispositivo = "cuda" if usar_gpu else "cpu"
_pipe = None
_candado = threading.Lock()


def obtener_pipe():
    """Carga el modelo solo la primera vez que se necesita."""
    global _pipe
    if _pipe is None:
        print("Cargando modelo...")
        p = StableDiffusionPipeline.from_pretrained(
            MODELO,
            torch_dtype=torch.float16 if usar_gpu else torch.float32,
            use_safetensors=True,
        )
        _pipe = p.to(dispositivo)
    return _pipe


@app.route("/")
def index():
    return render_template("index.html", dispositivo=dispositivo.upper())


@app.route("/api/generar", methods=["POST"])
def generar():
    datos = request.get_json(silent=True) or {}
    prompt = (datos.get("prompt") or "").strip()
    if not prompt:
        return jsonify(error="Escribe una descripción para generar la imagen."), 400
    if len(prompt) > 500:
        return jsonify(error="La descripción es demasiado larga (máximo 500 caracteres)."), 400

    ancho, alto = TAMANOS.get(datos.get("formato"), TAMANOS["cuadrado"])
    pasos = max(10, min(int(datos.get("pasos", 30)), 60))
    guia = max(1.0, min(float(datos.get("guia", 7.5)), 15.0))
    semilla = datos.get("semilla")
    semilla = int(semilla) if str(semilla or "").strip().lstrip("-").isdigit() else random.randint(0, 2**31 - 1)

    try:
        with _candado:  # una generación a la vez
            pipe = obtener_pipe()
            generador = torch.Generator(device=dispositivo).manual_seed(semilla)
            t0 = time.time()
            imagen = pipe(prompt, width=ancho, height=alto, num_inference_steps=pasos,
                          guidance_scale=guia, generator=generador).images[0]
            segundos = round(time.time() - t0, 1)
    except Exception as e:  # noqa: BLE001
        return jsonify(error=f"No se pudo generar la imagen: {e}"), 500

    nombre = time.strftime("%Y%m%d_%H%M%S")
    imagen.save(os.path.join(CARPETA, nombre + ".png"))
    meta = dict(archivo=nombre + ".png", prompt=prompt, pasos=pasos, guia=guia,
                semilla=semilla, formato=f"{ancho}×{alto}", segundos=segundos)
    with open(os.path.join(CARPETA, nombre + ".json"), "w", encoding="utf-8") as f:
        json.dump(meta, f, ensure_ascii=False)
    return jsonify(meta)


@app.route("/api/galeria")
def galeria():
    items = []
    for f in sorted(os.listdir(CARPETA), reverse=True):
        if f.endswith(".json"):
            with open(os.path.join(CARPETA, f), encoding="utf-8") as fh:
                items.append(json.load(fh))
    return jsonify(items[:24])


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=False)
