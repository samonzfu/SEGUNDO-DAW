import requests

response = requests.post(
    "http://localhost:11434/api/generate",
    json={
        "model": "granite4.1:8b",
        "prompt": "Hola ¿como estás?",
        "stream": False
    }
)

print(response.json()["response"])