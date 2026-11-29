# Versión de consola (el script original del curso, adaptado por Sara | samonzfu)
# pip3 install torch torchvision diffusers transformers accelerate safetensors --break-system-packages
import sys
import torch
from diffusers import StableDiffusionPipeline

modelo = "stable-diffusion-v1-5/stable-diffusion-v1-5"
usar_gpu = torch.cuda.is_available()

print("Cargando modelo...")
pipe = StableDiffusionPipeline.from_pretrained(
    modelo,
    torch_dtype=torch.float16 if usar_gpu else torch.float32,
    use_safetensors=True,
)
pipe = pipe.to("cuda" if usar_gpu else "cpu")

prompt = " ".join(sys.argv[1:]) or "A green Volkswagen Golf GTI over a California sunset"

print("Generando imagen...")
imagen = pipe(prompt, width=512, height=512, num_inference_steps=30, guidance_scale=7.5).images[0]
imagen.save("resultado.png")
print("Imagen guardada: resultado.png")
