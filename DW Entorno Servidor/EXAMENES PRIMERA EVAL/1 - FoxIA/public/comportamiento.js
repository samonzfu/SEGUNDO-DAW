const $=s=>document.querySelector(s);let csrf='',current=null,busy=false,register=false,version=0;
async function api(accion,data={}){const r=await fetch('servidor.php?accion='+encodeURIComponent(accion),{method:accion==='sesion'?'GET':'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':csrf},...(accion==='sesion'?{}:{body:JSON.stringify(data)})});const j=await r.json();if(!r.ok)throw Error(j.error||'Error de conexión');return j;}
function error(e){alert(e.message||String(e));}
function showAuth(){ $('#auth').hidden=false;$('#app').hidden=true; }
function showApp(user,token){csrf=token;$('#auth').hidden=true;$('#app').hidden=false;$('#profile-name').textContent=user.nombre;$('#avatar').textContent=user.nombre.charAt(0).toUpperCase();loadList();}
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
$('#composer').onsubmit=async e=>{e.preventDefault();const text=$('#message').value.trim();if(!text||busy)return;try{if(!current){const d=await api('crear');current=d.id;version++;}const id=current;$('#message').value='';resize();addMessage('usuario',text);setBusy(true);const typing=addMessage('ia','');typing.classList.add('typing');typing.querySelector('.message-content').innerHTML='<span class="dots" aria-label="FoxIA está escribiendo"><i></i><i></i><i></i></span>';try{const d=await api('enviar',{id,mensaje:text});typing.remove();if(current===id)addMessage('ia',d.respuesta);await loadList();const c=await api('mensajes',{id});if(current===id)$('#current-title').textContent=c.titulo;}catch(err){typing.remove();addMessage('ia','No se ha podido completar la respuesta: '+err.message);}finally{setBusy(false);$('#message').focus();}}catch(err){error(err);}};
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
