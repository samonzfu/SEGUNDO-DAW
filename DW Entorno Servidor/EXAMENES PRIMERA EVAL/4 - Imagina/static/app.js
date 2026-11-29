const $ = (id) => document.getElementById(id);
const form = $("formulario"), prompt_ = $("prompt"), boton = $("generar"), marco = $("marco");
const img = $("resultado"), estado = $("estado"), detalle = $("detalle"), barra = $("progreso");
let actual = null; // imagen que se está mostrando

// --- Tema claro / oscuro ---
function pintarTema() {
  $("tema").textContent = document.documentElement.dataset.tema === "oscuro" ? "Modo claro" : "Modo oscuro";
}
$("tema").addEventListener("click", () => {
  const nuevo = document.documentElement.dataset.tema === "oscuro" ? "claro" : "oscuro";
  document.documentElement.dataset.tema = nuevo;
  try { localStorage.setItem("tema", nuevo); } catch (e) { /* sin almacenamiento, no pasa nada */ }
  pintarTema();
});
pintarTema();

// --- Red: peticiones que no se rompen ante fallos puntuales ---
const espera = (ms) => new Promise((r) => setTimeout(r, ms));

async function api(url, opciones = {}, intentos = 3) {
  let ultimo;
  for (let i = 0; i < intentos; i++) {
    try {
      const ctl = new AbortController();
      const corte = setTimeout(() => ctl.abort(), 20000);
      const r = await fetch(url, { ...opciones, signal: ctl.signal });
      clearTimeout(corte);
      let datos = null;
      try { datos = await r.json(); } catch (e) { /* respuesta sin JSON */ }
      if (!r.ok) {
        const err = new Error((datos && datos.error) || `El servidor respondió con el error ${r.status}.`);
        err.definitivo = true; // un error del servidor no mejora reintentando
        throw err;
      }
      return datos;
    } catch (e) {
      if (e.definitivo) throw e;
      ultimo = e;
      await espera(800 * (i + 1));
    }
  }
  throw new Error("No se puede conectar con Imagina. Comprueba que app.py sigue ejecutándose.");
}

// --- Estado del modelo ---
async function pintarModelo() {
  const chip = $("chip-modelo");
  try {
    const m = await api("/api/modelo", {}, 1);
    const texto = { cargando: "cargando…", listo: "listo", error: "con error" }[m.estado] || m.estado;
    chip.textContent = `Modelo ${texto} · ${m.motor}`;
    chip.dataset.estado = m.estado;
    chip.title = m.mensaje || "Estado del modelo y dispositivo donde se ejecuta";
    if (m.estado === "cargando") setTimeout(pintarModelo, 2000);
  } catch (e) {
    chip.textContent = "Sin conexión con el servidor"; chip.dataset.estado = "error";
    setTimeout(pintarModelo, 5000);
  }
}
pintarModelo();

// --- Controles ---
if (document.body.dataset.cpu === "si") { $("pasos").value = 20; $("pasos-v").textContent = 20; }
prompt_.addEventListener("input", () => { $("cuenta").textContent = prompt_.value.length; });
$("pasos").addEventListener("input", (e) => { $("pasos-v").textContent = e.target.value; });
$("guia").addEventListener("input", (e) => { $("guia-v").textContent = e.target.value; });
document.querySelectorAll(".idea").forEach((b) => b.addEventListener("click", () => {
  prompt_.value = b.textContent; prompt_.dispatchEvent(new Event("input")); prompt_.focus();
}));

// --- Estado visual del marco ---
function mostrarMensaje(titulo, texto, error = false) {
  img.hidden = true; estado.hidden = false; marco.classList.toggle("error", error);
  estado.querySelector("strong").textContent = titulo;
  estado.querySelector("span").textContent = texto;
}

function ponerProgreso(fraccion) {
  barra.hidden = fraccion === null;
  if (fraccion !== null) barra.firstElementChild.style.width = `${Math.round(fraccion * 100)}%`;
}

function mostrarResultado(m) {
  actual = m;
  estado.hidden = true; marco.classList.remove("vacio", "error");
  img.src = "/static/generadas/" + m.archivo; img.alt = m.prompt; img.hidden = false;
  $("detalle-prompt").textContent = m.prompt;
  $("detalle-texto").textContent =
    `${m.formato} px, ${m.pasos} pasos, guía ${m.guia}, semilla ${m.semilla}, ${m.segundos} s`;
  $("descargar").href = img.src; $("descargar").download = m.archivo;
  $("reusar").onclick = () => {
    prompt_.value = m.prompt; $("semilla").value = m.semilla; $("negativo").value = m.negativo || "";
    prompt_.dispatchEvent(new Event("input")); prompt_.focus();
  };
  detalle.hidden = false;
}

// --- Generar ---
async function seguirTrabajo(id, t0) {
  let fallos = 0;
  while (true) {
    await espera(700);
    let e;
    try { e = await api(`/api/estado/${id}`, {}, 1); fallos = 0; }
    catch (err) {
      if (err.definitivo) throw err;
      if (++fallos > 8) throw err; // unos ~6 s sin respuesta seguidos: se da por perdido
      continue;
    }
    const seg = Math.round((Date.now() - t0) / 1000);
    if (e.estado === "listo") return e.resultado;
    if (e.estado === "error") throw new Error(e.error || "Error desconocido");
    if (e.estado === "en_cola") {
      mostrarMensaje("En cola", `Hay ${e.posicion} imagen(es) por delante. Llevas ${seg} s.`); ponerProgreso(null);
    } else if (e.estado === "cargando" || e.modelo === "cargando") {
      mostrarMensaje("Cargando el modelo", `Solo ocurre al arrancar y tarda más la primera vez. Llevas ${seg} s.`);
      ponerProgreso(null);
    } else {
      mostrarMensaje("Creando tu imagen", `Paso ${e.paso} de ${e.pasos}. Llevas ${seg} s.`);
      ponerProgreso(e.paso / e.pasos);
    }
  }
}

form.addEventListener("submit", async (ev) => {
  ev.preventDefault();
  const texto = prompt_.value.trim();
  if (!texto) return;
  boton.disabled = true; boton.textContent = "Generando…";
  marco.classList.add("cargando"); detalle.hidden = true;
  mostrarMensaje("Enviando tu descripción", "Un momento…"); ponerProgreso(null);
  try {
    const { id } = await api("/api/generar", {
      method: "POST", headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        prompt: texto, formato: form.formato.value, pasos: +$("pasos").value,
        guia: +$("guia").value, semilla: $("semilla").value, negativo: $("negativo").value,
      }),
    }, 2);
    const meta = await seguirTrabajo(id, Date.now());
    mostrarResultado(meta); cargarGaleria();
  } catch (e) {
    mostrarMensaje("No se pudo crear la imagen", e.message, true);
  } finally {
    ponerProgreso(null);
    marco.classList.remove("cargando");
    boton.disabled = false; boton.textContent = "Generar imagen";
  }
});

// --- Eliminar ---
$("borrar").addEventListener("click", async () => {
  if (!actual || !confirm("¿Eliminar esta imagen? No se puede deshacer.")) return;
  try {
    await api(`/api/galeria/${actual.archivo}`, { method: "DELETE" }, 1);
    actual = null; detalle.hidden = true; img.hidden = true; marco.classList.add("vacio");
    mostrarMensaje("Imagen eliminada", "Escribe otra descripción para crear una nueva.");
    cargarGaleria();
  } catch (e) { alert(e.message); }
});

// --- Galería ---
async function cargarGaleria() {
  const cont = $("galeria");
  try {
    const items = await api("/api/galeria", {}, 2);
    cont.innerHTML = "";
    if (!items.length) {
      const p = document.createElement("p");
      p.className = "galeria-vacia"; p.textContent = "Aún no has generado nada. Tu primera imagen se guardará aquí.";
      cont.append(p); return;
    }
    items.forEach((m) => {
      const b = document.createElement("button");
      b.type = "button"; b.className = "miniatura"; b.title = m.prompt;
      const i = document.createElement("img");
      i.src = "/static/generadas/" + m.archivo; i.alt = m.prompt; i.loading = "lazy";
      i.addEventListener("error", () => b.remove()); // imagen borrada o rota: se quita
      b.append(i);
      b.addEventListener("click", () => { mostrarResultado(m); window.scrollTo({ top: 0, behavior: "smooth" }); });
      cont.append(b);
    });
  } catch (e) { /* sin galería no pasa nada */ }
}
cargarGaleria();
