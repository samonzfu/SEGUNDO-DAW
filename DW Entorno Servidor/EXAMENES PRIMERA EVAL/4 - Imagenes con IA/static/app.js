const $ = (id) => document.getElementById(id);
const form = $("formulario"), prompt_ = $("prompt"), boton = $("generar"), marco = $("marco");
const img = $("resultado"), estado = $("estado"), detalle = $("detalle");
let temporizador = null;

// --- Tema claro / oscuro ---
function pintarTema() {
  const oscuro = document.documentElement.dataset.tema === "oscuro";
  $("tema").textContent = oscuro ? "Modo claro" : "Modo oscuro";
}
$("tema").addEventListener("click", () => {
  const nuevo = document.documentElement.dataset.tema === "oscuro" ? "claro" : "oscuro";
  document.documentElement.dataset.tema = nuevo;
  try { localStorage.setItem("tema", nuevo); } catch (e) {}
  pintarTema();
});
pintarTema();

// --- Controles ---
prompt_.addEventListener("input", () => { $("cuenta").textContent = prompt_.value.length; });
$("pasos").addEventListener("input", (e) => { $("pasos-v").textContent = e.target.value; });
$("guia").addEventListener("input", (e) => { $("guia-v").textContent = e.target.value; });
document.querySelectorAll(".idea").forEach((b) => b.addEventListener("click", () => {
  prompt_.value = b.textContent; prompt_.dispatchEvent(new Event("input")); prompt_.focus();
}));

function mostrarMensaje(titulo, texto) {
  img.hidden = true; estado.hidden = false;
  estado.innerHTML = "";
  const s = document.createElement("strong"); s.textContent = titulo;
  const p = document.createElement("span"); p.textContent = texto;
  estado.append(s, p);
}

function mostrarResultado(m) {
  estado.hidden = true; marco.classList.remove("vacio");
  img.src = "/static/generadas/" + m.archivo; img.alt = m.prompt; img.hidden = false;
  $("detalle-texto").textContent =
    `${m.formato} · ${m.pasos} pasos · guía ${m.guia} · semilla ${m.semilla} · ${m.segundos} s`;
  $("descargar").href = img.src; $("descargar").download = m.archivo;
  $("reusar").onclick = () => { prompt_.value = m.prompt; $("semilla").value = m.semilla;
    prompt_.dispatchEvent(new Event("input")); prompt_.focus(); };
  detalle.hidden = false;
}

// --- Generar ---
form.addEventListener("submit", async (ev) => {
  ev.preventDefault();
  const texto = prompt_.value.trim();
  if (!texto) return;
  boton.disabled = true; boton.textContent = "Generando…";
  marco.classList.add("cargando"); detalle.hidden = true;
  const t0 = Date.now();
  mostrarMensaje("Creando tu imagen", "La primera vez tarda más porque se carga el modelo.");
  temporizador = setInterval(() => {
    estado.querySelector("span").textContent = `Llevamos ${Math.round((Date.now() - t0) / 1000)} s. La primera vez tarda más porque se carga el modelo.`;
  }, 1000);
  try {
    const r = await fetch("/api/generar", {
      method: "POST", headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        prompt: texto, formato: form.formato.value, pasos: +$("pasos").value,
        guia: +$("guia").value, semilla: $("semilla").value,
      }),
    });
    const datos = await r.json();
    if (!r.ok) throw new Error(datos.error || "Error desconocido");
    mostrarResultado(datos); cargarGaleria();
  } catch (e) {
    mostrarMensaje("No se pudo generar la imagen", e.message);
  } finally {
    clearInterval(temporizador);
    marco.classList.remove("cargando");
    boton.disabled = false; boton.textContent = "Generar imagen";
  }
});

// --- Galería ---
async function cargarGaleria() {
  try {
    const items = await (await fetch("/api/galeria")).json();
    const cont = $("galeria");
    if (!items.length) return;
    cont.innerHTML = "";
    items.forEach((m) => {
      const b = document.createElement("button");
      b.type = "button"; b.className = "miniatura"; b.title = m.prompt;
      const i = document.createElement("img");
      i.src = "/static/generadas/" + m.archivo; i.alt = m.prompt; i.loading = "lazy";
      b.append(i); b.addEventListener("click", () => { mostrarResultado(m); window.scrollTo({ top: 0, behavior: "smooth" }); });
      cont.append(b);
    });
  } catch (e) { /* sin galería no pasa nada */ }
}
cargarGaleria();
