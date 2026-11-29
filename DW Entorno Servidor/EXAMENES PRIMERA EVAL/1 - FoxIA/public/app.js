const $=s=>document.querySelector(s);let csrf='',current=null,busy=false,register=false,version=0;
let modelo='',modelos=[],defecto='granite4.1:8b',modelosError=null,cargandoModelos=false;try{modelo=localStorage.getItem('foxia-modelo')||'';}catch(e){}
function apiError(j,status){const e=new Error(j.error||'Error desconocido');e.codigo=j.codigo||'';e.ayuda=j.ayuda||'';e.detalle=j.detalle||'';e.status=status||0;return e;}
async function api(accion,data={}){
  let r;
  try{r=await fetch('servidor.php?accion='+encodeURIComponent(accion),{method:accion==='sesion'?'GET':'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},...(accion==='sesion'?{}:{body:JSON.stringify(data)})});}
  catch(err){throw apiError({codigo:'sin_conexion',error:'No se pudo conectar con el servidor de FoxIA.',ayuda:'Comprueba que Apache/PHP (o «php -S») sigue en marcha y que no has perdido la conexión.',detalle:String(err&&err.message||err)});}
  const txt=await r.text();let j=null;try{j=txt?JSON.parse(txt):null;}catch(_){}
  if(j&&typeof j==='object'&&r.ok)return j;
  if(r.status===401&&!['login','registro','sesion'].includes(accion)){showAuth();throw apiError({codigo:'sesion_caducada',error:'Tu sesión ha caducado.',ayuda:'Vuelve a iniciar sesión para seguir.'},401);}
  if(j&&j.error)throw apiError(j,r.status);
  throw apiError(txt.trim()
    ?{codigo:'respuesta_no_json',error:'El servidor devolvió algo que no es JSON (HTTP '+r.status+').',ayuda:'Suele ser un error de PHP. Mira el registro de errores de PHP (en XAMPP: apache/logs/error.log).',detalle:txt.replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').trim().slice(0,300)}
    :{codigo:'respuesta_vacia_servidor',error:'El servidor no devolvió ninguna respuesta (HTTP '+r.status+').',ayuda:'Suele pasar cuando PHP corta la petición por tardar demasiado o se bloquea. Prueba con un modelo más pequeño y mira el registro de errores de PHP (en XAMPP: apache/logs/error.log).',detalle:'Cuerpo de la respuesta vacío'},r.status);
}
function toast(msg){let t=$('#toast');if(!t){t=document.createElement('div');t.id='toast';t.setAttribute('role','alert');document.body.append(t);}t.textContent=msg;t.classList.add('show');clearTimeout(toast.t);toast.t=setTimeout(()=>t.classList.remove('show'),4500);}
function error(e){toast((e&&e.message)||String(e));}
function showAuth(){ $('#auth').hidden=false;$('#app').hidden=true; }
function showApp(user,token){csrf=token;$('#auth').hidden=true;$('#app').hidden=false;$('#profile-name').textContent=user.nombre;$('#avatar').textContent=user.nombre.charAt(0).toUpperCase();loadList();loadModels();}
function setRegister(value){register=value;$('#register-fields').hidden=!value;$('#tab-login').classList.toggle('selected',!value);$('#tab-registro').classList.toggle('selected',value);$('#auth-submit').textContent=value?'Crear cuenta':'Entrar';$('#auth-error').textContent='';$('#auth-form').elements.contrasena.autocomplete=value?'new-password':'current-password';}
$('#tab-login').onclick=()=>setRegister(false);$('#tab-registro').onclick=()=>setRegister(true);
$('#auth-form').onsubmit=async e=>{e.preventDefault();const form=e.currentTarget;const b=Object.fromEntries(new FormData(form));$('#auth-submit').disabled=true;try{const d=await api(register?'registro':'login',b);form.reset();showApp(d.usuario,d.csrf);}catch(err){$('#auth-error').textContent=err.message;}finally{$('#auth-submit').disabled=false;}};
function closeSide(){$('#entities-panel').classList.remove('open');$('#shade').classList.remove('visible');}
$('#open-side').onclick=()=>{$('#entities-panel').classList.add('open');$('#shade').classList.add('visible');};$('#close-side').onclick=closeSide;$('#shade').onclick=closeSide;
function applyTheme(t){const dark=t==='dark';document.body.classList.toggle('dark',dark);$('#theme-label').textContent=dark?'Modo claro':'Modo oscuro';$('#theme-icon').textContent=dark?'☀':'☾';try{localStorage.setItem('ia-theme',t);}catch(e){}}
let savedTheme=null;try{savedTheme=localStorage.getItem('ia-theme');}catch(e){}
applyTheme(savedTheme==='dark'?'dark':'light');
$('#theme').onclick=()=>applyTheme(document.body.classList.contains('dark')?'light':'dark');
async function loadList(){const d=await api('listar');const list=$('#conversations');list.replaceChildren();for(const c of d.conversaciones){const row=document.createElement('div');row.className='conversation'+(current===c.id?' active':'');const btn=document.createElement('button');btn.className='conversation-title';btn.textContent='◷  '+(c.titulo||'Sin título');btn.title=c.titulo;btn.onclick=()=>openChat(c.id);const del=document.createElement('button');del.className='delete-chat';del.textContent='×';del.title='Eliminar conversación';del.onclick=async()=>{if(!confirm('¿Eliminar esta conversación y sus mensajes?'))return;try{await api('eliminar',{id:c.id});if(current===c.id){current=null;version++;renderEmpty();}await loadList();}catch(e){error(e);}};row.append(btn,del);list.append(row);}}
function renderEmpty(){ $('#messages').replaceChildren();$('#welcome').hidden=false;$('#current-title').textContent='Nueva conversación';}
async function openChat(id){if(busy)return;current=id;const v=++version;closeSide();try{const d=await api('mensajes',{id});if(v!==version)return;$('#current-title').textContent=d.titulo;$('#messages').replaceChildren();$('#welcome').hidden=d.mensajes.length>0;for(const m of d.mensajes)addMessage(m.emisor,m.mensaje);await loadList();scrollBottom();}catch(e){error(e);}}
async function newChat(){if(busy)return;try{const d=await api('crear');await openChat(d.id);$('#message').focus();}catch(e){error(e);}}
$('#new').onclick=newChat;
$('#rename').onclick=async()=>{if(!current)return;const title=prompt('Nuevo título de la conversación',$('#current-title').textContent);if(!title||!title.trim())return;try{await api('renombrar',{id:current,titulo:title.trim()});$('#current-title').textContent=title.trim();await loadList();}catch(e){error(e);}};
$('#logout').onclick=async()=>{if(busy)return;try{await api('logout');csrf='';current=null;version++;showAuth();}catch(e){error(e);}};
function addMessage(role,text){
  const user=role==='usuario';
  const item=document.createElement('article');item.className='message '+(user?'user':'assistant');
  const icon=document.createElement('div');icon.className='message-avatar';
  if(user)icon.textContent=$('#avatar').textContent; // el avatar de la IA (zorro) se pone por CSS
  const body=document.createElement('div');body.className='message-body';
  const content=document.createElement('div');content.className='message-content';
  if(user){content.textContent=text;}
  else{
    content.classList.add('md');content.innerHTML=renderMarkdown(text);item.dataset.raw=text;
    if(text){const acts=document.createElement('div');acts.className='msg-actions';acts.innerHTML='<button type="button" class="copy-btn" data-copy="msg">Copiar respuesta</button>';body.append(content,acts);}
    else body.append(content);
  }
  if(user)body.append(content);
  item.append(icon,body);$('#messages').append(item);$('#welcome').hidden=true;scrollBottom();return item;
}
function scrollBottom(){$('#scroll').scrollTop=$('#scroll').scrollHeight;}
function setBusy(value){busy=value;$('#send').disabled=value;$('#message').disabled=value;$('#new').disabled=value;}
$('#composer').onsubmit=async e=>{e.preventDefault();const text=$('#message').value.trim();if(!text||busy)return;try{if(!current){const d=await api('crear');current=d.id;version++;}}catch(err){error(err);return;}const id=current;$('#message').value='';resize();addMessage('usuario',text);ask(id,text);};
async function ask(id,text){
  setBusy(true);
  const typing=addMessage('ia','');typing.classList.add('typing');
  const box=typing.querySelector('.message-content');box.innerHTML='<span class="dots" aria-label="FoxIA está escribiendo"><i></i><i></i><i></i></span>';
  const hint=setTimeout(()=>{const s=document.createElement('span');s.className='typing-hint';s.textContent='Sigue trabajando… los modelos grandes pueden tardar un rato.';box.append(s);},15000);
  let ok=false;
  try{const d=await api('enviar',{id,mensaje:text,modelo:modelo||defecto});typing.remove();ok=true;if(current===id)addMessage('ia',d.respuesta);}
  catch(err){typing.remove();if(current===id)addError(err,()=>ask(id,text));else error(err);}
  finally{clearTimeout(hint);setBusy(false);$('#message').focus();}
  if(ok){try{await loadList();const c=await api('mensajes',{id});if(current===id)$('#current-title').textContent=c.titulo;}catch(_){}}
}
function resize(){const el=$('#message');el.style.height='auto';el.style.height=Math.min(el.scrollHeight,200)+'px';}$('#message').addEventListener('input',resize);$('#message').addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey&&!e.isComposing){e.preventDefault();$('#composer').requestSubmit();}});
document.querySelectorAll('[data-prompt]').forEach(b=>b.onclick=()=>{$('#message').value=b.dataset.prompt;resize();$('#message').focus();});
api('sesion').then(d=>{if(d.usuario)showApp(d.usuario,d.csrf);else showAuth();}).catch(()=>showAuth());

/* ---------- Markdown seguro para las respuestas de la IA ---------- */
function esc(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
function inlineMd(s){
  const codes=[];
  s=s.replace(/`([^`\n]+)`/g,(m,c)=>{codes.push(c);return '\u0000'+(codes.length-1)+'\u0000';});
  s=esc(s);
  s=s.replace(/\[([^\]\n]+)\]\((https?:\/\/[^\s)]+)\)/g,'<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
  s=s.replace(/\*\*([^*\n]+)\*\*/g,'<strong>$1</strong>').replace(/__([^_\n]+)__/g,'<strong>$1</strong>');
  s=s.replace(/(^|[^*\w])\*([^*\s][^*\n]*?)\*(?!\*)/g,'$1<em>$2</em>');
  return s.replace(/\u0000(\d+)\u0000/g,(m,i)=>'<code>'+esc(codes[i])+'</code>');
}
const LI=/^(\s*)([-*+]|\d{1,3}[.)])\s+(.*)$/;
const SEP=/^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)*\|?\s*$/;
function cells(l){return l.trim().replace(/^\|/,'').replace(/\|$/,'').split('|').map(c=>c.trim());}
function dedent(ls){const k=Math.min(...ls.filter(l=>l.trim()).map(l=>l.match(/^\s*/)[0].length));return ls.map(l=>l.slice(Math.min(k,l.match(/^\s*/)[0].length)));}
function startsBlock(l){return /^\s*```/.test(l)||/^\s{0,3}#{1,6}\s/.test(l)||/^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test(l)||LI.test(l)||/^\s*>/.test(l);}
function codeBlock(code,lang){return '<div class="code-block"><div class="code-head"><span>'+esc(lang||'código')+'</span><button type="button" class="copy-btn" data-copy="code">Copiar</button></div><pre><code>'+esc(code)+'</code></pre></div>';}
function renderBlocks(lines){
  let out='',i=0,m;
  while(i<lines.length){
    const line=lines[i];
    if(!line.trim()){i++;continue;}
    if((m=line.match(/^\s*```\s*([\w+#.-]*)\s*$/))){
      const buf=[];i++;
      while(i<lines.length&&!/^\s*```\s*$/.test(lines[i])){buf.push(lines[i]);i++;}
      i++;out+=codeBlock(buf.join('\n'),m[1]);continue;
    }
    if((m=line.match(/^\s{0,3}(#{1,6})\s+(.*?)\s*#*\s*$/))){const lv=Math.min(m[1].length+2,6);out+='<h'+lv+'>'+inlineMd(m[2])+'</h'+lv+'>';i++;continue;}
    if(/^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test(line)){out+='<hr>';i++;continue;}
    if(line.includes('|')&&i+1<lines.length&&lines[i+1].includes('|')&&lines[i+1].includes('-')&&SEP.test(lines[i+1])){
      const head=cells(line),al=cells(lines[i+1]).map(c=>c.startsWith(':')&&c.endsWith(':')?'center':c.endsWith(':')?'right':'left');
      i+=2;let rows='';
      while(i<lines.length&&lines[i].trim()&&lines[i].includes('|')){rows+='<tr>'+cells(lines[i]).map((c,k)=>'<td style="text-align:'+(al[k]||'left')+'">'+inlineMd(c)+'</td>').join('')+'</tr>';i++;}
      out+='<div class="table-wrap"><table><thead><tr>'+head.map((c,k)=>'<th style="text-align:'+(al[k]||'left')+'">'+inlineMd(c)+'</th>').join('')+'</tr></thead><tbody>'+rows+'</tbody></table></div>';continue;
    }
    if(/^\s*>/.test(line)){
      const buf=[];while(i<lines.length&&/^\s*>/.test(lines[i])){buf.push(lines[i].replace(/^\s*>\s?/,''));i++;}
      out+='<blockquote>'+renderBlocks(buf)+'</blockquote>';continue;
    }
    if((m=line.match(LI))){
      const base=m[1].length,ordered=/\d/.test(m[2]),start=parseInt(m[2],10),items=[];
      while(i<lines.length){
        const l=lines[i],mm=l.match(LI);
        if(mm&&mm[1].length===base){if(/\d/.test(mm[2])!==ordered)break;items.push({t:mm[3],c:[]});i++;continue;}
        if(!l.trim()){let k=i+1;while(k<lines.length&&!lines[k].trim())k++;const nx=k<lines.length&&lines[k].match(LI);if(nx&&nx[1].length>=base&&(nx[1].length>base||/\d/.test(nx[2])===ordered)){i=k;continue;}break;}
        if(items.length&&(mm?mm[1].length>base:/^\s+\S/.test(l))){items[items.length-1].c.push(l);i++;continue;}
        break;
      }
      const tag=ordered?'ol':'ul';
      out+='<'+tag+(ordered&&start>1?' start="'+start+'"':'')+'>'+items.map(it=>'<li>'+inlineMd(it.t)+(it.c.length?renderBlocks(dedent(it.c)):'')+'</li>').join('')+'</'+tag+'>';continue;
    }
    const buf=[];
    while(i<lines.length&&lines[i].trim()&&(!buf.length||!startsBlock(lines[i]))){buf.push(lines[i]);i++;}
    out+='<p>'+buf.map(inlineMd).join('<br>')+'</p>';
  }
  return out;
}
function renderMarkdown(src){return renderBlocks(String(src||'').replace(/\r\n?/g,'\n').split('\n'));}
async function copyText(text,btn){
  try{await navigator.clipboard.writeText(text);}
  catch(e){const t=document.createElement('textarea');t.value=text;t.style.position='fixed';t.style.opacity='0';document.body.append(t);t.select();try{document.execCommand('copy');}catch(_){}t.remove();}
  const old=btn.textContent;btn.textContent='¡Copiado!';setTimeout(()=>{btn.textContent=old;},1500);
}
$('#messages').addEventListener('click',e=>{
  const b=e.target.closest('.copy-btn');if(!b)return;
  if(b.dataset.copy==='code')copyText(b.closest('.code-block').querySelector('code').textContent,b);
  else copyText(b.closest('.message').dataset.raw||'',b);
});


/* ---------- Errores de la IA ---------- */
const CAMBIAR_MODELO=['modelo_no_encontrado','sin_memoria','modelo_incompatible','respuesta_vacia','tiempo_agotado'];
function addError(err,retry){
  const item=addMessage('ia','');item.classList.add('error');
  const c=item.querySelector('.message-content');c.classList.remove('md');c.replaceChildren();
  const t=document.createElement('div');t.className='err-title';const ic=document.createElement('span');ic.className='err-icon';ic.textContent='!';t.append(ic,document.createTextNode(err.message));c.append(t);
  if(err.ayuda){const p=document.createElement('p');p.className='err-help';p.textContent=err.ayuda;c.append(p);}
  const acts=document.createElement('div');acts.className='err-actions';
  const rb=document.createElement('button');rb.type='button';rb.className='err-btn';rb.textContent='↻ Reintentar';rb.onclick=()=>{item.remove();retry();};acts.append(rb);
  if(CAMBIAR_MODELO.includes(err.codigo)){const mb=document.createElement('button');mb.type='button';mb.className='err-btn sec';mb.textContent='Cambiar de modelo';mb.onclick=()=>{openModelMenu();};acts.append(mb);}
  c.append(acts);
  if(err.detalle){const d=document.createElement('details');d.className='err-detail';const s=document.createElement('summary');s.textContent='Detalles técnicos';const code=document.createElement('code');code.textContent=err.detalle;d.append(s,code);c.append(d);}
  if(['ollama_apagado','ollama_conexion'].includes(err.codigo))setModelStatus(false);
  scrollBottom();return item;
}

/* ---------- Selector de modelo de Ollama ---------- */
function setModelStatus(ok){$('#model-dot').className='status-dot'+(ok===false?' off':'');}
function renderModelButton(){$('#model-name').textContent=modelo||defecto;}
function fmtSize(b){return b>=1e9?(b/1e9).toFixed(1).replace('.',',')+' GB':b>=1e6?Math.round(b/1e6)+' MB':'';}
async function loadModels(){
  cargandoModelos=true;renderModelMenu();
  try{
    const d=await api('modelos');modelos=d.modelos;defecto=d.defecto||defecto;modelosError=null;setModelStatus(true);
    const names=modelos.map(m=>m.nombre);
    if(!modelo||!names.includes(modelo))modelo=names.includes(defecto)?defecto:(names[0]||defecto);
  }catch(err){modelos=[];modelosError=err;setModelStatus(false);}
  cargandoModelos=false;renderModelButton();renderModelMenu();
}
function renderModelMenu(){
  const m=$('#model-menu');m.replaceChildren();
  const head=document.createElement('div');head.className='model-menu-head';head.textContent='Modelos instalados en Ollama';m.append(head);
  if(modelosError){
    const e=document.createElement('div');e.className='model-menu-error';const st=document.createElement('strong');st.textContent=modelosError.message;e.append(st);
    if(modelosError.ayuda)e.append(document.createTextNode(modelosError.ayuda));m.append(e);
  }else if(cargandoModelos&&!modelos.length){
    const e=document.createElement('div');e.className='model-menu-error';e.textContent='Buscando modelos…';m.append(e);
  }else if(!modelos.length){
    const e=document.createElement('div');e.className='model-menu-error';e.append(document.createTextNode('No hay ningún modelo descargado. Instala uno con '));const c=document.createElement('code');c.textContent='ollama pull '+defecto;e.append(c);m.append(e);
  }else{
    for(const x of modelos){
      const b=document.createElement('button');b.type='button';b.className='model-opt';b.setAttribute('role','option');b.setAttribute('aria-selected',String(x.nombre===modelo));
      const w=document.createElement('span');const n=document.createElement('span');n.className='nm';n.textContent=x.nombre;const mt=document.createElement('span');mt.className='meta';mt.textContent=[x.parametros,x.cuantizacion,fmtSize(x.tamano)].filter(Boolean).join(' · ');
      w.append(n,mt);b.append(w);if(x.nombre===modelo){const k=document.createElement('span');k.className='tick';k.textContent='✓';b.append(k);}
      b.onclick=()=>selectModel(x.nombre);m.append(b);
    }
  }
  const f=document.createElement('div');f.className='model-foot';const hint=document.createElement('span');hint.textContent='Añade más con ollama pull';
  const rb=document.createElement('button');rb.type='button';rb.textContent='↻ Actualizar';rb.onclick=loadModels;f.append(hint,rb);m.append(f);
}
function selectModel(n){modelo=n;try{localStorage.setItem('foxia-modelo',n);}catch(e){}renderModelButton();renderModelMenu();closeModelMenu();}
function openModelMenu(){$('#model-menu').hidden=false;$('#model-btn').setAttribute('aria-expanded','true');loadModels();}
function closeModelMenu(){$('#model-menu').hidden=true;$('#model-btn').setAttribute('aria-expanded','false');}
$('#model-btn').onclick=()=>{$('#model-menu').hidden?openModelMenu():closeModelMenu();};
document.addEventListener('click',e=>{if(!e.target.closest('#model-wrap')&&!e.target.closest('.err-btn'))closeModelMenu();});
document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModelMenu();});
renderModelButton();
