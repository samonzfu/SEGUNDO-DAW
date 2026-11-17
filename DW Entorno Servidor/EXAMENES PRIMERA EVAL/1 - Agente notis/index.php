<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#3a1630">
<title>SARA | Notificaciones</title>
<style>
:root{--marca:#3a1630;--primario:#893e5d;--acento:#aa597a;--fondo:#f8f2f5;--superficie:#fff;--texto:#3a1630;--secundario:#7c5a6c;--borde:#ecdce4;--suave:#f6ebf0;--enlace:#893e5d;--error:#b42318;--sombra:#3a163026;color-scheme:light}
:root[data-tema="oscuro"]{--primario:#aa597a;--fondo:#1c0a17;--superficie:#2a1023;--texto:#f6e9ef;--secundario:#cfaabc;--borde:#4c2443;--suave:#3a1630;--enlace:#e3a9c2;--error:#ff9a8c;--sombra:#00000066;color-scheme:dark}
*{box-sizing:border-box}
body{margin:0;background:var(--fondo);color:var(--texto);font-family:system-ui,-apple-system,"Segoe UI",sans-serif}
button,input,select{font:inherit}
button{cursor:pointer}
button:focus-visible,input:focus-visible,select:focus-visible{outline:3px solid var(--acento);outline-offset:2px}
[hidden]{display:none!important}

.app{max-width:600px;min-height:100dvh;margin:auto;background:var(--superficie);padding-bottom:calc(85px + env(safe-area-inset-bottom))}
.logo{display:block;flex-shrink:0}

/* Cabecera */
.top{position:sticky;top:0;z-index:10;background:var(--marca);color:#fff;padding:calc(16px + env(safe-area-inset-top)) 20px 14px;display:flex;align-items:center;gap:12px}
.top .logo{width:40px;height:40px}
.top .titulo{flex:1;min-width:0}
.top h1{margin:0;font-size:20px;font-weight:650;line-height:1.2}
.top p{margin:3px 0 0;color:#e6cbd8;font-size:13px}
.link{background:none;border:1px solid #ffffff55;border-radius:10px;color:#fff;font-size:13px;padding:8px 12px}
.tema{width:38px;height:38px;display:grid;place-items:center;border:1px solid #ffffff55;border-radius:10px;background:none;color:#fff;padding:0}
.tema svg{width:20px;height:20px}

/* Filtros */
.estado-push{margin:8px 0 0;font-size:12px;color:var(--secundario)}
.filtros{display:flex;gap:8px;padding:16px 20px}
.filtros button{border:0;border-radius:20px;padding:9px 16px;background:var(--suave);color:var(--secundario);font-size:13px}
.filtros button.activo,.primary{background:var(--primario)!important;color:#fff!important}
.primary:hover{background:var(--acento)!important}
.agente-filtro{padding:0 20px 14px}
.agente-filtro label{display:block;font-size:12px;font-weight:650;color:var(--secundario);margin-bottom:6px}
.agente-filtro select{width:100%;padding:11px;border:1px solid var(--borde);border-radius:10px;background:var(--superficie);color:var(--texto)}

/* Lista de avisos */
.listado{padding:0 14px}
.fecha-grupo{padding:14px 6px 10px;font-size:13px;font-weight:650;color:var(--secundario)}
.notificacion{display:flex;align-items:flex-start;gap:13px;padding:16px 12px;border:0;border-bottom:1px solid var(--borde);width:100%;text-align:left;background:var(--superficie);color:var(--texto)}
.notificacion.no-leida{background:var(--suave);box-shadow:inset 3px 0 0 var(--acento)}
.notificacion.abierta{background:var(--suave)}
.icono{width:43px;height:43px;flex-shrink:0;border-radius:13px;display:grid;place-items:center;background:var(--suave);font-size:21px}
.no-leida .icono{background:var(--superficie)}
.contenido{flex:1;min-width:0}
.cabecera{display:flex;align-items:baseline;justify-content:space-between;gap:10px}
.cabecera h3{margin:0;font-size:15px;font-weight:650}
.cabecera time{font-size:11px;color:var(--secundario);white-space:nowrap}
.contenido p{margin:6px 0 0;font-size:13px;line-height:1.5;color:var(--secundario);overflow-wrap:anywhere}
.agente-tag{display:block;font-size:11px;font-weight:650;color:var(--enlace);margin-top:5px}
.resumen{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.detalle{white-space:pre-wrap;color:var(--texto)!important;padding-top:12px;border-top:1px solid var(--borde);margin-top:12px!important}
.punto{width:8px;height:8px;border-radius:50%;background:var(--acento);flex-shrink:0;margin-top:7px}
.empty{padding:40px 20px;text-align:center;color:var(--secundario)}

/* Barra inferior */
.bottom{position:fixed;bottom:0;left:50%;transform:translateX(-50%);width:100%;max-width:600px;min-height:72px;display:flex;background:var(--superficie);border-top:1px solid var(--borde);padding-bottom:env(safe-area-inset-bottom)}
.bottom button{flex:1;border:0;background:none;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;color:var(--secundario);font-size:11px}
.bottom button svg{width:24px;height:24px}
.bottom button.activo{color:var(--enlace);font-weight:700}

/* Inicio de sesión */
.login{max-width:420px;margin:0 auto;padding:calc(28px + env(safe-area-inset-top)) 24px 30px}
.login-top{display:flex;align-items:center;justify-content:space-between;margin-bottom:56px}
.login .logo{width:56px;height:56px}
.login .tema{color:var(--enlace);border-color:var(--borde)}
.login h1{margin:0 0 8px;font-size:28px;font-weight:650}
.login p{margin:0;color:var(--secundario);font-size:14px}
.campo{display:block;margin:20px 0 8px;font-size:13px;font-weight:650}
.entrada{display:block;width:100%;border:1px solid var(--borde);border-radius:10px;padding:13px;background:var(--superficie);color:var(--texto)}
.entrada:focus-visible{border-color:var(--acento)}
.primary{width:100%;border:0;border-radius:10px;padding:14px;margin-top:22px;font-weight:650}
.error{color:var(--error);font-size:13px;min-height:20px}

@media(min-width:650px){body{padding:30px 0}.app{border-radius:18px;box-shadow:0 10px 40px var(--sombra);overflow:clip}}
</style>
<script>try{var t=localStorage.getItem('sara_tema');if(t!=='claro'&&t!=='oscuro')t=matchMedia('(prefers-color-scheme: dark)').matches?'oscuro':'claro';document.documentElement.dataset.tema=t;}catch(e){}</script>
<link rel="manifest" href="manifest.webmanifest">
<link rel="apple-touch-icon" href="icon-192.png">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><symbol id="logoSara" viewBox="0 0 48 48"><rect width="48" height="48" rx="12" fill="#aa597a"/><text x="24" y="35" text-anchor="middle" font-family="Georgia,serif" font-size="32" font-weight="700" fill="#fff">S</text></symbol></svg>
<div class="app">
  <div id="loginView" class="login" hidden>
    <div class="login-top"><svg class="logo" role="img" aria-label="Sara"><use href="#logoSara"/></svg><button type="button" class="tema" id="temaLogin" aria-label="Cambiar entre modo claro y oscuro"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg></button></div>
    <h1>Notificaciones</h1><p>Accede a tu bandeja de avisos.</p>
    <form id="loginForm">
      <label class="campo" for="usuario">Usuario</label>
      <input class="entrada" id="usuario" autocomplete="username" required>
      <label class="campo" for="password">Contraseña</label>
      <input class="entrada" id="password" type="password" autocomplete="current-password" required>
      <button class="primary" type="submit">Iniciar sesión</button>
      <p class="error" id="loginError" role="alert"></p>
    </form>
  </div>
  <div id="appView" hidden>
    <header class="top"><svg class="logo" role="img" aria-label="Sara"><use href="#logoSara"/></svg><div class="titulo"><h1>Notificaciones</h1><p id="contador">Cargando...</p></div><button type="button" class="tema" id="temaApp" aria-label="Cambiar entre modo claro y oscuro"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/></svg></button><button type="button" class="link" id="salir">Salir</button></header>
    <main><div style="padding:12px 20px 0"><button type="button" id="activarPush" class="primary" style="margin:0" hidden>Activar notificaciones en este dispositivo</button><p id="pushEstado" class="estado-push"></p></div><div class="filtros"><button type="button" class="activo" data-filtro="todas">Todas</button><button type="button" data-filtro="no-leidas">No leídas</button></div><div class="agente-filtro"><label for="agenteSelect">Filtrar por agente</label><select id="agenteSelect"><option value="">Todos los agentes</option></select></div><section class="listado" id="listado" aria-live="polite"></section></main>
    <nav class="bottom" aria-label="Navegación principal"><button type="button" id="inicioNav"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/></svg>Inicio</button><button type="button" class="activo" id="avisosNav"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>Avisos</button><button type="button" id="perfilNav"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>Perfil</button></nav>
  </div>
</div>
<script>
'use strict';
const STORAGE_KEY='sara_notificaciones_auth_v3';
let token=localStorage.getItem(STORAGE_KEY)||'';
let notificaciones=[];
let filtro='todas';
let agenteFiltro='';
const abiertos=new Set();
let cargando=false;
const $=id=>document.getElementById(id);
function mostrarLogin(mensaje=''){$('loginView').hidden=false;$('appView').hidden=true;$('loginError').textContent=mensaje;}
function mostrarApp(){$('loginView').hidden=true;$('appView').hidden=false;}
async function api(accion,datos=null){
 const options={method:datos===null?'GET':'POST',headers:{'Content-Type':'application/json'}};
 if(token) options.headers['X-Session-Token']=token;
 if(datos!==null) options.body=JSON.stringify({...datos,accion});
 const res=await fetch('api.php'+(datos===null?'?accion='+encodeURIComponent(accion):''),options);
 const json=await res.json();
 if(!res.ok) {const error=new Error(json.error||'Error HTTP '+res.status);error.status=res.status;throw error;}
 return json;
}
function fechaLocal(iso){const s=iso.replace(' ','T')+'Z';return new Date(s);}
function grupoFecha(iso){const d=fechaLocal(iso);if(Number.isNaN(d.getTime()))return 'Anterior';const hoy=new Date();const dia=new Date(hoy.getFullYear(),hoy.getMonth(),hoy.getDate());const n=new Date(d.getFullYear(),d.getMonth(),d.getDate());const dif=Math.round((dia-n)/86400000);if(dif===0)return 'Hoy';if(dif===1)return 'Ayer';return new Intl.DateTimeFormat('es-ES',{day:'numeric',month:'long',year:'numeric'}).format(d);}
async function cargarAgentes(){
 const r=await api('agentes');const sel=$('agenteSelect');const anterior=sel.value;
 sel.replaceChildren(new Option('Todos los agentes',''));
 for(const a of r.agentes)sel.add(new Option(a.nombre+' ('+a.total+')',a.clave));
 if(notificaciones.some(n=>!n.agente_clave))sel.add(new Option('Sin agente','__sin_agente__'));
 sel.value=anterior;
}
function render(){
 const sinLeer=notificaciones.filter(n=>!Number(n.leida)).length;
 $('contador').textContent=sinLeer===1?'1 notificación sin leer':sinLeer+' notificaciones sin leer';
 const root=$('listado');root.replaceChildren();let ultimo='';let visibles=0;
 for(const n of notificaciones){if(filtro==='no-leidas'&&Number(n.leida))continue;if(agenteFiltro && (n.agente_clave||'__sin_agente__')!==agenteFiltro)continue;visibles++;
  const grupo=grupoFecha(n.creada);if(grupo!==ultimo){const h=document.createElement('div');h.className='fecha-grupo';h.textContent=grupo;root.append(h);ultimo=grupo;}
  const article=document.createElement('button');article.type='button';article.className='notificacion'+(!Number(n.leida)?' no-leida':'');
  const ico=document.createElement('div');ico.className='icono';ico.textContent=n.icono;
  const content=document.createElement('div');content.className='contenido';const head=document.createElement('div');head.className='cabecera';const title=document.createElement('h3');title.textContent=n.titulo;const time=document.createElement('time');time.dateTime=n.creada;const date=fechaLocal(n.creada);time.textContent=Number.isNaN(date.getTime())?'':new Intl.DateTimeFormat('es-ES',{hour:'2-digit',minute:'2-digit'}).format(date);head.append(title,time);const tag=document.createElement('span');tag.className='agente-tag';tag.textContent=n.agente_nombre;const p=document.createElement('p');p.className='resumen';p.textContent=n.descripcion.split('\n').find(x=>x.trim())||n.descripcion;content.append(head,tag,p);if(abiertos.has(Number(n.id))){article.classList.add('abierta');const detalle=document.createElement('p');detalle.className='detalle';detalle.textContent=n.descripcion;content.append(detalle);}article.append(ico,content);
  if(!Number(n.leida)){const punto=document.createElement('span');punto.className='punto';article.append(punto);}
  article.addEventListener('click',async()=>{const id=Number(n.id);if(abiertos.has(id))abiertos.delete(id);else abiertos.add(id);if(!Number(n.leida)){try{await api('leer',{id});n.leida=1;}catch(e){alert(e.message);}}render();});
  root.append(article);
 }
 if(!visibles){const p=document.createElement('p');p.className='empty';p.textContent='No hay notificaciones para mostrar.';root.append(p);}
}
async function cargar(){if(!token||cargando)return;cargando=true;try{const r=await api('listar');notificaciones=r.notificaciones;await cargarAgentes();mostrarApp();render();}catch(e){if(e.status===401){token='';localStorage.removeItem(STORAGE_KEY);mostrarLogin('La sesión ha caducado. Inicia sesión.');}else{$('contador').textContent='No se pudo actualizar: '+e.message;}}finally{cargando=false;}}
$('loginForm').addEventListener('submit',async e=>{e.preventDefault();$('loginError').textContent='';const btn=e.submitter;btn.disabled=true;try{const r=await api('login',{usuario:$('usuario').value.trim(),password:$('password').value});token=r.token;localStorage.setItem(STORAGE_KEY,token);$('password').value='';mostrarApp();await cargar();await prepararPWA();}catch(err){$('loginError').textContent=err.message;}finally{btn.disabled=false;}});
$('salir').addEventListener('click',async()=>{try{await api('logout',{});}catch(e){}token='';localStorage.removeItem(STORAGE_KEY);notificaciones=[];mostrarLogin();});
document.querySelectorAll('[data-filtro]').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('[data-filtro]').forEach(x=>x.classList.remove('activo'));b.classList.add('activo');filtro=b.dataset.filtro;render();}));
$('agenteSelect').addEventListener('change',e=>{agenteFiltro=e.target.value;render();});
$('inicioNav').addEventListener('click',()=>{filtro='todas';document.querySelector('[data-filtro="todas"]').click();window.scrollTo({top:0,behavior:'smooth'});});
$('avisosNav').addEventListener('click',()=>cargar());
$('perfilNav').addEventListener('click',async()=>{const actual=prompt('Contraseña actual (Cancelar para salir):');if(actual===null)return;const nueva=prompt('Nueva contraseña (mínimo 12 caracteres):');if(nueva===null)return;try{await api('cambiar_password',{actual,nueva});token='';localStorage.removeItem(STORAGE_KEY);mostrarLogin('Contraseña cambiada. Vuelve a entrar.');}catch(e){alert(e.message);}});
async function prepararPWA(){
 if(!('serviceWorker' in navigator))return;
 try {await navigator.serviceWorker.register('./sw.js');}catch(e){console.warn('Service Worker:',e);return;}
 if(!('PushManager' in window)||!('Notification' in window)){$('pushEstado').textContent='Este navegador no admite notificaciones push.';return;}
 try {const r=await api('push_config');if(!r.disponible){$('pushEstado').textContent='Push pendiente de configurar en el servidor (VAPID y Composer).';return;}
 const reg=await navigator.serviceWorker.ready;const existente=await reg.pushManager.getSubscription();
 if(existente){await api('push_suscribir',{subscription:existente.toJSON()});$('pushEstado').textContent='Notificaciones push activadas.';return;}
 $('activarPush').hidden=false;
 }catch(e){console.warn('Push:',e);}
}
function urlBase64ToUint8Array(base64){const p='='.repeat((4-base64.length%4)%4);const raw=atob((base64+p).replace(/-/g,'+').replace(/_/g,'/'));return Uint8Array.from([...raw].map(c=>c.charCodeAt(0)));}
$('activarPush').addEventListener('click',async()=>{try{
 const permiso=await Notification.requestPermission();if(permiso!=='granted')throw Error('Permiso de notificaciones denegado');
 const config=await api('push_config');if(!config.disponible)throw Error('Push no configurado en el servidor');
 const reg=await navigator.serviceWorker.ready;
 const sub=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:urlBase64ToUint8Array(config.publicKey)});
 await api('push_suscribir',{subscription:sub.toJSON()});$('activarPush').hidden=true;$('pushEstado').textContent='Notificaciones push activadas.';
 }catch(e){$('pushEstado').textContent=e.message;}});
if('serviceWorker' in navigator)navigator.serviceWorker.addEventListener('message',e=>{if(e.data?.type==='abrir-notificacion')cargar();});
function alternarTema(){const nuevo=document.documentElement.dataset.tema==='oscuro'?'claro':'oscuro';document.documentElement.dataset.tema=nuevo;try{localStorage.setItem('sara_tema',nuevo);}catch(e){}}
$('temaLogin').addEventListener('click',alternarTema);$('temaApp').addEventListener('click',alternarTema);
if(token){mostrarApp();cargar().then(prepararPWA);}else mostrarLogin();
setInterval(()=>{if(token&&!document.hidden)cargar();},15000);
document.addEventListener('visibilitychange',()=>{if(!document.hidden&&token)cargar();});
</script>
</body>
</html>
