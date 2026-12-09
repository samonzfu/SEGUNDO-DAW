# Hacer lista de requisitos a descargar.
# Elegir temática. Ej: crear un libro.

import gc, hashlib, shutil, mimetypes, os, traceback, sys
from urllib.parse import urlsplit
import base64, json, re, threading, time, uuid, zipfile, io
from pathlib import Path
import requests
from flask import Flask, Response, request, jsonify, send_file, render_template_string, abort
from playwright.sync_api import sync_playwright

app = Flask(__name__)
ROOT = Path(__file__).resolve().parent / 'proyectos_web'
ROOT.mkdir(exist_ok=True)
OLLAMA = 'http://localhost:11434/api/generate'
JOBS = {}
LOCK = threading.Lock()
GPU_LOCK = threading.Lock()
DIFFUSION = os.environ.get("SD_MODEL", "stable-diffusion-v1-5/stable-diffusion-v1-5")

def ai(model, prompt, images=None, structured=False):
    data = {'model':model,'prompt':prompt,'stream':False,'options':{'num_ctx':8192,'temperature':0.3},'keep_alive':0}
    if images: data['images'] = [base64.b64encode(p.read_bytes()).decode() for p in images]
    if structured:
        data['format'] = structured if isinstance(structured, dict) else {'type':'object','properties':{'score':{'type':'integer','minimum':0,'maximum':100},'target':{'type':'string','enum':['html','css','images']},'feedback':{'type':'string'}},'required':['score','target','feedback'],'additionalProperties':False}
        data['options']['temperature'] = 0
    r = requests.post(OLLAMA,json=data,timeout=600)
    r.raise_for_status()
    return r.json()['response']

def clean(s):
    m = re.search(r'```(?:html|css)?\s*\n(.*?)```',s,re.S|re.I)
    return (m.group(1) if m else s).strip()

def emit(j, agent, message, **extra):
    with LOCK: j['events'].append(dict(agent=agent,message=message,**extra))

def parse_evaluation(raw):
    result = json.loads(raw)
    if not isinstance(result, dict): raise ValueError('Se esperaba un objeto JSON')
    score = result.get('score')
    target = result.get('target')
    feedback = result.get('feedback')
    if type(score) is not int or not 0 <= score <= 100:
        raise ValueError('score ausente o inválido')
    if target not in ('html', 'css', 'images') or not isinstance(feedback, str) or not feedback.strip():
        raise ValueError('target o feedback inválido')
    return score, target, feedback

def image_paths(html, css):
    return sorted(set(re.findall(r'assets/[a-zA-Z0-9_-]+\.png', html + '\n' + css)))

def generate_images(j, v, html, css, feedback, regenerate):
    paths = image_paths(html, css)
    if len(paths) > 8:
        raise ValueError('Máximo de ocho imágenes por versión')
    if not paths:
        emit(j, 'Imágenes', 'No se solicitaron imágenes en el código')
        return
    cache = j['folder'] / 'image_cache'; cache.mkdir(exist_ok=True)
    (v / 'assets').mkdir(exist_ok=True)
    pending = []
    for path in paths:
        cached = cache / Path(path).name
        if cached.exists() and not regenerate:
            shutil.copy2(cached, v / path)
            emit(j, 'Imágenes', 'Reutilizando ' + path, image=path, image_version=int(v.name))
        else:
            pending.append(path)
    if not pending: return
    schema = {'type':'object','properties':{'prompt':{'type':'string'},'shape':{'type':'string','enum':['landscape','portrait','square']}},'required':['prompt','shape']}
    plans = []
    for path in pending:
        raw = ai(j['code'], f"""Actúa como director de arte. Diseña una imagen para {path}.
Devuelve JSON con prompt en inglés para Stable Diffusion, detallando sujeto, composición, iluminación, estilo y colores, sin texto ni logotipos. shape: landscape, portrait o square.
Petición: {j['prompt']}\nHTML: {html}\nCSS: {css}\nCorrecciones: {feedback}""", structured=schema)
        plan = json.loads(raw)
        if not isinstance(plan.get('prompt'), str) or not plan['prompt'].strip():
            raise ValueError('Prompt de imagen inválido: ' + raw)
        plans.append((path, plan))
    (v/'image_plan.json').write_text(json.dumps(plans,ensure_ascii=False,indent=2),encoding='utf-8')
    try:
        import torch
        import torchvision
        from transformers import CLIPImageProcessor
        from diffusers import StableDiffusionPipeline
    except Exception as exc:
        emit(j, 'Imágenes', 'Error de dependencias de Stable Diffusion. Comprueba torch/torchvision y transformers/diffusers.', code=traceback.format_exc())
        raise RuntimeError(f'No se pudo importar Stable Diffusion: {exc}. Consulta el detalle del agente Imágenes.') from exc
    if not torch.cuda.is_available(): raise RuntimeError('Stable Diffusion requiere CUDA en esta configuración')
    pipe = None
    try:
        emit(j,'Imágenes','Cargando Stable Diffusion en CUDA…')
        pipe = StableDiffusionPipeline.from_pretrained(DIFFUSION,torch_dtype=torch.float16,use_safetensors=True).to('cuda')
        pipe.enable_attention_slicing()
        for i,(path,plan) in enumerate(plans,1):
            w,h = {'landscape':(768,512),'portrait':(512,768),'square':(512,512)}.get(plan.get('shape'),(512,512))
            emit(j,'Imágenes',f'Generando {i}/{len(plans)}: {path}',code=plan['prompt'])
            def progress(pipeline, step, timestep, kwargs):
                if (step+1)%5==0: emit(j,'Imágenes',f'{path}: paso {step+1}/30')
                return kwargs
            image = pipe(plan['prompt'],negative_prompt='blurry, low quality, distorted, watermark, text, letters',width=w,height=h,num_inference_steps=30,guidance_scale=7.5,callback_on_step_end=progress).images[0]
            image.save(v/path)
            shutil.copy2(v/path,cache/Path(path).name)
            emit(j,'Imágenes','Imagen generada: '+path,image=path,image_version=int(v.name))
    finally:
        del pipe
        gc.collect(); torch.cuda.empty_cache()

def run(j):
    with GPU_LOCK:
        run_locked(j)

def run_locked(j):
    folder = j['folder']; html = css = ''; target = 'html'; feedback = ''; best = -1; best_version = None
    try:
        for n in range(1,j['rounds']+1):
            v = folder / str(n); v.mkdir()
            emit(j,'Sistema',f'Iteración {n}',iteration=n)
            if target == 'html':
                emit(j,'HTML','Generando estructura HTML…')
                html = clean(ai(j['code'],f'''Eres un arquitecto web. Devuelve exclusivamente un documento HTML5 completo en español salvo que el usuario pida otro idioma. Incluye contenido real, estructura semántica y clases descriptivas. Enlaza style.css. No uses JavaScript, CSS inline, recursos externos ni formularios con acciones externas. Incluye entre 2 y 5 imágenes relevantes usando img con alt descriptivo y rutas assets/nombre-descriptivo.png (solo letras ASCII, números y guiones). El agente de imágenes generará estos archivos. No uses URLs externas, imágenes data ni srcset. Petición: {j['prompt']}\nHTML anterior: {html}\nCorrecciones: {feedback}'''))
                if '<html' not in html.lower(): raise ValueError('El modelo no devolvió HTML completo')
                if 'style.css' not in html: html = re.sub(r'</head\s*>','<link rel="stylesheet" href="style.css"></head>',html,count=1,flags=re.I)
                emit(j,'HTML','HTML generado',code=html)
            if target != 'images':
                emit(j,'CSS','Diseñando la interfaz…')
                css = clean(ai(j['code'],f'''Eres un diseñador web experto. Devuelve únicamente CSS válido, sin markdown. Crea un diseño profesional, responsive, con jerarquía, espaciado, tipografía y contraste excelentes. No uses recursos externos. Puedes usar fondos url(assets/nombre-descriptivo.png) para imágenes generadas localmente; máximo ocho imágenes distintas entre HTML y CSS. Petición: {j['prompt']}\nHTML: {html}\nCSS anterior: {css}\nCorrecciones: {feedback}'''))
                emit(j,'CSS','CSS generado',code=css)
            (v/'index.html').write_text(html,encoding='utf-8'); (v/'style.css').write_text(css,encoding='utf-8')
            emit(j,'Imágenes','Preparando recursos visuales…')
            generate_images(j,v,html,css,feedback,target=='images')
            emit(j,'Playwright','Capturando escritorio y móvil…')
            issues=[]
            with sync_playwright() as p:
                browser=p.chromium.launch(headless=True)
                try:
                    for name,w,h in [('desktop',1440,900),('mobile',390,844)]:
                        ctx=browser.new_context(viewport={'width':w,'height':h},java_script_enabled=False,service_workers='block')
                        def route(r):
                            # Only serve the two generated files; block all other network access.
                            url=r.request.url
                            if url=='https://preview.invalid/index.html': r.fulfill(status=200,content_type='text/html',body=html)
                            elif url=='https://preview.invalid/style.css': r.fulfill(status=200,content_type='text/css',body=css)
                            elif url.startswith('https://preview.invalid/assets/'):
                                rel=urlsplit(url).path.lstrip('/')
                                if re.fullmatch(r'assets/[a-zA-Z0-9_-]+\.png',rel) and (v/rel).is_file():
                                    r.fulfill(status=200,content_type='image/png',body=(v/rel).read_bytes())
                                else: r.abort()
                            else: r.abort()
                        ctx.route('**/*',route)
                        page=ctx.new_page(); page.goto('https://preview.invalid/index.html',wait_until='load',timeout=20000)
                        broken = page.locator('img').evaluate_all('(imgs) => imgs.filter(i => !i.complete || i.naturalWidth === 0).map(i => i.getAttribute("src"))')
                        if broken: issues.append(f'{name}: imágenes rotas: {broken}')
                        if page.evaluate('document.documentElement.scrollWidth > window.innerWidth + 2'): issues.append(f'{name}: desbordamiento horizontal')
                        page.screenshot(path=str(v/f'{name}.png'),animations='disabled',timeout=20000)
                        ctx.close()
                finally: browser.close()
            emit(j,'Playwright','Capturas disponibles',version=n)
            emit(j,'Visión','Evaluando ambas capturas…')
            evaluation_prompt = f"""Evalúa estas capturas de escritorio y móvil. Petición original: {j['prompt']}.
Puntúa estética, jerarquía, legibilidad, responsive y cumplimiento de 0 a 100.
Devuelve exactamente un objeto JSON como {{"score":72,"target":"css","feedback":"Mejorar contraste"}}.
Usa target html para estructura o contenido, css para diseño e images para calidad o pertinencia de las imágenes. Sé exigente.
Problemas técnicos detectados: {issues}."""
            for attempt in range(1,4):
                raw = ''
                try:
                    raw = ai(j['vision'], evaluation_prompt, [v/'desktop.png',v/'mobile.png'], True)
                    (v/f'evaluation_raw_{attempt}.txt').write_text(raw,encoding='utf-8')
                    score,target,feedback = parse_evaluation(raw)
                    break
                except (ValueError, TypeError, requests.RequestException) as exc:
                    emit(j,'Visión',f'Evaluación inválida ({attempt}/3): {exc}',code=raw)
            else:
                emit(j,'Sistema','No se obtuvo una evaluación válida. Resultado sin aprobar.',done=True,approved=False,version=best_version or n)
                return
            if issues:
                score = min(score, j['threshold']-1)
                target = 'html' if any('imágenes rotas' in x for x in issues) else 'css'
                feedback += ' | Playwright: ' + '; '.join(issues)
            (v/'evaluation.json').write_text(json.dumps(dict(score=score,target=target,feedback=feedback),ensure_ascii=False,indent=2),encoding='utf-8')
            if score>best: best=score; best_version=n
            emit(j,'Visión',feedback,score=score,target=target)
            if score>=j['threshold']:
                emit(j,'Sistema','Web aprobada',done=True,approved=True,version=n,score=score); return
            emit(j,'Sistema',f'Revisión solicitada al agente {target.upper()}')
        emit(j,'Sistema','Límite alcanzado. Mejor versión disponible, sin aprobar.',done=True,approved=False,version=best_version,score=best)
    except Exception as e:
        emit(j,'Sistema',f'Error: {e}',done=True,approved=False,version=best_version,code=traceback.format_exc())

@app.post('/start')
def start():
    d=request.get_json(); prompt=str(d.get('prompt','')).strip()
    if not prompt: return jsonify(error='Introduce un prompt'),400
    key=uuid.uuid4().hex; folder=ROOT/key; folder.mkdir()
    j=dict(folder=folder,prompt=prompt,code=str(d.get('code','qwen2.5:3b')),vision=str(d.get('vision','gemma3:4b')),threshold=max(1,min(100,int(d.get('threshold',85)))),rounds=max(1,min(20,int(d.get('rounds',5)))),events=[])
    JOBS[key]=j; threading.Thread(target=run,args=(j,),daemon=True).start(); return jsonify(id=key)

@app.get('/events/<key>')
def events(key):
    j=JOBS.get(key)
    if not j: abort(404)
    def stream():
        i=0
        while True:
            with LOCK: batch=j['events'][i:]
            for e in batch:
                i+=1; yield 'data: '+json.dumps(e,ensure_ascii=False)+'\n\n'
                if e.get('done'): return
            if not batch: yield ': heartbeat\n\n'; time.sleep(.5)
    return Response(stream(),mimetype='text/event-stream',headers={'Cache-Control':'no-cache','X-Accel-Buffering':'no'})

def version_path(key,n):
    if key not in JOBS: abort(404)
    p=JOBS[key]['folder']/str(n)
    if not p.is_dir(): abort(404)
    return p

@app.get('/capture/<key>/<int:n>/<name>')
def capture(key,n,name):
    if name not in ('desktop','mobile'): abort(404)
    return send_file(version_path(key,n)/f'{name}.png',mimetype='image/png')

@app.get('/asset/<key>/<int:n>/<name>')
def asset(key,n,name):
    if not re.fullmatch(r'[a-zA-Z0-9_-]+\.png',name): abort(404)
    return send_file(version_path(key,n)/'assets'/name,mimetype='image/png')

@app.get('/download/<key>/<int:n>')
def download(key,n):
    p=version_path(key,n); b=io.BytesIO()
    with zipfile.ZipFile(b,'w',zipfile.ZIP_DEFLATED) as z:
        for name in ('index.html','style.css'): z.write(p/name,name)
        for asset in (p/'assets').glob('*.png'): z.write(asset, 'assets/'+asset.name)
    b.seek(0); return send_file(b,as_attachment=True,download_name='web.zip',mimetype='application/zip')

@app.get('/')
def index(): return render_template_string(PAGE)

PAGE='''<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Web Agents Studio</title><style>
*{box-sizing:border-box}body{margin:0;background:#f0f2f5;color:#182132;font:14px system-ui}header{background:#172033;color:white;padding:18px 24px}header h1{margin:0;font-size:22px}header p{margin:5px 0;color:#aab8cf}main{display:grid;grid-template-columns: minmax(320px,38%) 1fr;gap:16px;padding:16px;height:calc(100vh - 90px)}section{background:white;border:1px solid #dce1e8;border-radius:12px;padding:16px;min-height:0;overflow:auto}textarea,input,button{font:inherit;border:1px solid #ccd3de;border-radius:7px;padding:10px;width:100%}textarea{min-height:90px;resize:vertical}label{display:block;font-size:12px;color:#58657a;margin:8px 0}button{background:#235bd6;color:white;font-weight:bold;cursor:pointer;margin-top:12px}button:disabled{opacity:.5}.settings{display:grid;grid-template-columns:1fr 1fr;gap:8px}.agents{display:grid;grid-template-columns:repeat(5,1fr);gap:5px;margin:15px 0}.agent{padding:9px 3px;text-align:center;background:#edf0f5;border-radius:6px;font-size:11px}.active{background:#235bd6;color:white}.event{border-bottom:1px solid #eee;padding:10px 0;white-space:pre-wrap;overflow-wrap:anywhere}.event b{color:#235bd6}pre{max-height:200px;overflow:auto;background:#f4f6fa;padding:10px;font-size:11px}img{width:100%;border:1px solid #ddd;border-radius:6px}#mobile{max-width:390px}a{color:#235bd6}h2{font-size:17px;margin-top:0}#status{font-weight:bold;margin:12px 0}@media(max-width:850px){main{display:block;height:auto}section{margin-bottom:12px}}
.flow svg{width:100%;max-height:550px;display:block}.flow-node rect,.flow-node>path{fill:#f1f5f9;stroke:#cbd5e1;stroke-width:1.5}.flow-node text{fill:#182132;text-anchor:middle;font-size:12px;font-weight:600}.flow-node .sub{font-size:10px;font-weight:400}.flow-node.active rect,.flow-node.active>path{fill:#235bd6;stroke:#235bd6}.flow-node.active text{fill:white}.flow-node.complete rect{fill:#dcfce7;stroke:#16a34a}.flow-node.failed rect,.flow-node.failed>path{fill:#fee2e2;stroke:#dc2626}.edge{fill:none;stroke:#8794a8;stroke-width:1.5;marker-end:url(#arr)}.return{fill:none;stroke:#dc2626;stroke-dasharray:4 4;opacity:.25;marker-end:url(#back)}.return.selected{opacity:1;stroke-width:3}.yes,.no{font-size:11px;fill:#16803c}.no{fill:#dc2626}</style><header><h1>Web Agents Studio</h1><p>Arquitectura · Diseño · Imágenes · Renderizado · Evaluación visual</p></header><main><section><h2>Orquestador</h2><textarea id="prompt" placeholder="Describe la web que quieres crear…"></textarea><div class="settings"><label>Modelo de código<input id="code" value="qwen2.5:3b"></label><label>Modelo de visión<input id="vision" value="gemma3:4b"></label><label>Calidad mínima<input id="threshold" type="number" min="1" max="100" value="85"></label><label>Iteraciones máximas<input id="rounds" type="number" min="1" max="20" value="5"></label></div><button id="start">Construir web</button><div class="flow"><svg viewBox="0 0 360 550" role="img" aria-label="Flujo de agentes"><defs><marker id="arr" markerWidth="7" markerHeight="7" refX="6" refY="3" orient="auto"><path d="M0 0L6 3L0 6Z" fill="#8794a8"/></marker><marker id="back" markerWidth="7" markerHeight="7" refX="6" refY="3" orient="auto"><path d="M0 0L6 3L0 6Z" fill="#dc2626"/></marker></defs>
<g class="flow-node" id="initial"><rect x="15" y="5" width="250" height="38" rx="8"/><text x="140" y="28">Prompt inicial</text></g>
<path class="edge" d="M140 43 V65"/><g class="agent flow-node" id="HTML"><rect x="15" y="65" width="250" height="43" rx="8"/><text x="140" y="83">1 · Arquitecto HTML</text><text class="sub" x="140" y="99">Estructura y contenido</text></g><path class="edge" d="M140 108 V130"/><g class="agent flow-node" id="CSS"><rect x="15" y="130" width="250" height="43" rx="8"/><text x="140" y="148">2 · Diseñador CSS</text><text class="sub" x="140" y="164">Estética y responsive</text></g><path class="edge" d="M140 173 V195"/><g class="agent flow-node" id="Imágenes"><rect x="15" y="195" width="250" height="43" rx="8"/><text x="140" y="213">3 · Stable Diffusion</text><text class="sub" x="140" y="229">Generación de recursos</text></g><path class="edge" d="M140 238 V260"/><g class="agent flow-node" id="Playwright"><rect x="15" y="260" width="250" height="43" rx="8"/><text x="140" y="278">4 · Playwright</text><text class="sub" x="140" y="294">Capturas escritorio y móvil</text></g><path class="edge" d="M140 303 V325"/><g class="agent flow-node" id="Visión"><rect x="15" y="325" width="250" height="43" rx="8"/><text x="140" y="343">5 · Evaluador visual</text><text class="sub" x="140" y="359">Puntuación y correcciones</text></g><path class="edge" d="M140 368 V390"/><g id="decision" class="flow-node"><path d="M140 390 L255 430 L140 470 L25 430Z"/><text x="140" y="425">¿Calidad mínima?</text><text class="sub" id="flow-score" x="140" y="443">Pendiente</text></g><path class="edge" d="M140 470 V500"/><text x="150" y="489" class="yes">Sí</text><g id="approved" class="flow-node"><rect x="15" y="500" width="250" height="40" rx="8"/><text x="140" y="525">Web aprobada</text></g><text x="273" y="421" class="no">No</text><path id="return-html" class="return" d="M255 430 H330 V86 H267"/><path id="return-css" class="return" d="M255 430 H315 V151 H267"/><path id="return-images" class="return" d="M255 430 H300 V216 H267"/></svg></div><div id="status">Esperando instrucciones</div><div id="log"></div></section><section><h2>Previsualización en directo</h2><p id="result"></p><div id="gallery" style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px"></div><img id="desktop" hidden><h2>Vista móvil</h2><img id="mobile" hidden></section></main><script>
const $=id=>document.getElementById(id);let source;function preview(id,n){for(const name of ['desktop','mobile']){$(name).src=`/capture/${id}/${n}/${name}`;$(name).hidden=false;}}$('start').onclick=async()=>{if(!$('prompt').value.trim())return;$('start').disabled=true;document.querySelectorAll('.flow-node').forEach(x=>x.classList.remove('active','complete','failed'));document.querySelectorAll('.return').forEach(x=>x.classList.remove('selected'));$('flow-score').textContent='Pendiente';$('log').replaceChildren();$('gallery').replaceChildren();$('result').replaceChildren();$('desktop').hidden=$('mobile').hidden=true;$('status').textContent='Iniciando…';try{const data={};for(const k of ['prompt','code','vision','threshold','rounds'])data[k]=$(k).value;const r=await fetch('/start',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)});if(!r.ok)throw Error(await r.text());const {id}=await r.json();source=new EventSource('/events/'+id);source.onmessage=ev=>{const e=JSON.parse(ev.data);if(e.iteration){document.querySelectorAll('.flow-node').forEach(x=>x.classList.remove('active','complete','failed'));$('initial').classList.add('complete');$('flow-score').textContent='Iteración '+e.iteration;}if($(e.agent)?.classList.contains('agent')){document.querySelectorAll('.agent.active').forEach(x=>{if(x.id!==e.agent){x.classList.remove('active');x.classList.add('complete');}});$(e.agent).classList.add('active');}if(e.score!==undefined){$('flow-score').textContent=e.score+'/100';$('decision').classList.add('active');}if(e.target){document.querySelectorAll('.return').forEach(x=>x.classList.toggle('selected',x.id==='return-'+e.target && e.score<Number($('threshold').value)));}if(e.done){document.querySelectorAll('.agent.active').forEach(x=>{x.classList.remove('active');x.classList.add(e.message.startsWith('Error:')?'failed':'complete');});$('decision').classList.remove('active');$('decision').classList.add(e.approved?'complete':'failed');if(e.approved)$('approved').classList.add('complete');}const item=document.createElement('div');item.className='event';const b=document.createElement('b');b.textContent=e.agent+' · ';item.append(b,document.createTextNode(e.message+(e.score!==undefined?' ['+e.score+'/100]':'')));if(e.code){const d=document.createElement('details'),s=document.createElement('summary'),p=document.createElement('pre');s.textContent='Ver código';p.textContent=e.code;d.append(s,p);item.append(d);}$('log').prepend(item);$('status').textContent=e.message;if(e.image){const img=document.createElement('img');img.src=`/asset/${id}/${e.image_version}/${e.image.split('/').pop()}`;img.alt=e.image;img.title=e.image;$('gallery').append(img);}if(e.version)preview(id,e.version);if(e.done){source.close();$('start').disabled=false;if(e.version){const a=document.createElement('a');a.href=`/download/${id}/${e.version}`;a.textContent=e.approved?'Descargar web aprobada':'Descargar versión disponible (no aprobada)';$('result').replaceChildren(a);}}};source.onerror=()=>{$('status').textContent='Conexión interrumpida; intentando reconectar…';};}catch(e){$('status').textContent=e.message;$('start').disabled=false;}};
</script></html>'''

if __name__=='__main__': app.run(host='127.0.0.1',port=5000,threaded=True,debug=False)
