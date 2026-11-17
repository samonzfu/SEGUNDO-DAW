let entrada = document.querySelector("main input")
let mensajes = document.querySelector("main section")
let titulo = document.querySelector("#titulo")
let historial = document.querySelector("#historial")
let botonConversaciones = document.querySelector("#sup-conversaciones .superentidad")
let botonNueva = document.querySelector("#nueva")
let botonMenu = document.querySelector("#menu")
let velo = document.querySelector("#velo")

let conversacionActual = null // id de la conversación abierta (null = nueva, todavía sin guardar)
let vista = 0                 // cambia al cambiar de conversación (para ignorar respuestas tardías)
let enviando = false          // true mientras espero la respuesta de la IA
let lista = []                // conversaciones del historial

/* ---------- Mensajes ---------- */

function crearMensaje(texto, clase){
  let articulo = document.createElement("article")
  articulo.className = clase
  articulo.textContent = texto // textContent: el texto nunca se interpreta como HTML
  mensajes.appendChild(articulo)
  mensajes.scrollTop = mensajes.scrollHeight
  return articulo
}

function crearPensando(){
  let articulo = document.createElement("article")
  articulo.className = "ia pensando"
  articulo.innerHTML = "<i></i><i></i><i></i>"
  mensajes.appendChild(articulo)
  mensajes.scrollTop = mensajes.scrollHeight
  return articulo
}

function mostrarBienvenida(){
  mensajes.innerHTML = `
    <div class="bienvenida">
      <div class="logo">m</div>
      <h2>¿En qué puedo ayudarte?</h2>
      <p>Soy meerkatIA, tu asistente virtual. Escríbeme tu consulta para empezar.</p>
    </div>
  `
}

/* ---------- Historial de conversaciones ---------- */

function grupoDe(fecha){
  let hoy = new Date()
  hoy.setHours(0, 0, 0, 0)
  let dia = new Date(fecha * 1000)
  dia.setHours(0, 0, 0, 0)
  let dias = Math.round((hoy - dia) / 86400000)
  if(dias <= 0) return "Hoy"
  if(dias == 1) return "Ayer"
  if(dias <= 7) return "Últimos 7 días"
  return "Anteriores"
}

function pintarHistorial(){
  historial.innerHTML = ""
  if(lista.length == 0){
    let vacio = document.createElement("p")
    vacio.className = "vacio"
    vacio.textContent = "Todavía no tienes conversaciones."
    historial.appendChild(vacio)
    return
  }
  let grupoAnterior = ""
  lista.forEach(function(c){
    let grupo = grupoDe(c.fecha)
    if(grupo != grupoAnterior){
      let cabecera = document.createElement("h2")
      cabecera.textContent = grupo
      historial.appendChild(cabecera)
      grupoAnterior = grupo
    }
    let boton = document.createElement("button")
    boton.type = "button"
    boton.className = "conversacion" + (c.id == conversacionActual ? " activa" : "")
    boton.textContent = c.titulo
    boton.title = c.titulo
    boton.onclick = function(){ abrirConversacion(c.id) }
    historial.appendChild(boton)
  })
}

function cargarHistorial(){
  fetch("servidor.php?accion=listar")
    .then(function(retorno){ return retorno.json() })
    .then(function(datos){
      lista = Array.isArray(datos) ? datos : []
      pintarHistorial()
    })
    .catch(function(){
      historial.innerHTML = ""
      let error = document.createElement("p")
      error.className = "vacio"
      error.textContent = "No se ha podido cargar el historial."
      historial.appendChild(error)
    })
}

function abrirConversacion(id){
  vista++
  let miVista = vista
  conversacionActual = id
  pintarHistorial()
  cerrarPanelMovil()
  fetch("servidor.php?accion=abrir&id=" + encodeURIComponent(id))
    .then(function(retorno){ return retorno.json() })
    .then(function(datos){
      if(miVista != vista) return // mientras cargaba, he cambiado de conversación
      if(datos.error) throw new Error(datos.error)
      titulo.textContent = datos.titulo
      mensajes.innerHTML = ""
      datos.mensajes.forEach(function(m){
        crearMensaje(m.mensaje, m.emisor == "usuario" ? "usuario" : "ia")
      })
      entrada.focus()
    })
    .catch(function(){
      if(miVista != vista) return
      mensajes.innerHTML = ""
      crearMensaje("No he podido cargar esta conversación.", "ia")
    })
}

function nuevaConversacion(){
  vista++
  conversacionActual = null
  titulo.textContent = "Nueva conversación"
  mostrarBienvenida()
  pintarHistorial()
  cerrarPanelMovil()
  entrada.focus()
}

/* ---------- Panel lateral ---------- */

botonConversaciones.onclick = function(){
  let abierto = this.getAttribute("aria-expanded") == "true"
  this.setAttribute("aria-expanded", abierto ? "false" : "true")
}

botonNueva.onclick = nuevaConversacion

// En móvil el panel es un cajón lateral
botonMenu.onclick = function(){ document.body.classList.add("panel-abierto") }
velo.onclick = cerrarPanelMovil
function cerrarPanelMovil(){ document.body.classList.remove("panel-abierto") }

/* ---------- Enviar mensajes ---------- */

entrada.onkeyup = function(e){
  if(e.key == "Enter"){
    // Atrapo el valor del input
    let valor = this.value.trim()
    if(valor == "" || enviando) return
    let miVista = vista
    // Lo pongo en los mensajes
    let bienvenida = mensajes.querySelector(".bienvenida")
    if(bienvenida) bienvenida.remove()
    crearMensaje(valor, "usuario")
    let pensando = crearPensando()
    // Vacío el input
    this.value = ""
    // Lo envío al servidor (si la conversación es nueva, el servidor la crea)
    let datosEnvio = new URLSearchParams()
    datosEnvio.set("mensaje", valor)
    if(conversacionActual) datosEnvio.set("conversacion", conversacionActual)
    enviando = true
    fetch("servidor.php", {method: "POST", body: datosEnvio})
      .then(function(retorno){ return retorno.json() })
      .then(function(datos){
        enviando = false
        if(datos.error) throw new Error(datos.error)
        if(miVista == vista){
          pensando.remove()
          crearMensaje(datos.respuesta, "ia")
          if(!conversacionActual){
            conversacionActual = datos.id_conversacion
            titulo.textContent = datos.titulo
          }
        }
        cargarHistorial()
      })
      .catch(function(){
        enviando = false
        if(miVista == vista){
          pensando.remove()
          crearMensaje("No he podido conectar con el servidor.", "ia")
        }
      })
  }
}

/* ---------- Al cargar la página ---------- */

mostrarBienvenida()
cargarHistorial()
