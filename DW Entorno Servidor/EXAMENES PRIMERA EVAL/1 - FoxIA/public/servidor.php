<?php
declare(strict_types=1);
// ---- Configuración de FoxIA ----
const OLLAMA_URL='http://127.0.0.1:11434';   // dónde escucha Ollama
const MODELO_DEFECTO='granite4.1:8b';        // modelo que se usa si no eliges otro
const OLLAMA_TIMEOUT=600;                    // segundos máximos esperando una respuesta
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('session.use_strict_mode','1');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_samesite','Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure','1');
session_start();
function respond($data, int $status=200): never { http_response_code($status); echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE); exit; }
function fail(string $message,int $status=400): never {respond(['error'=>$message],$status);}

$GLOBALS['pendiente']=null; // id del mensaje del usuario que aún no tiene respuesta
function limpiar_pendiente(): void {
 global $db;
 if(!empty($GLOBALS['pendiente'])&&isset($db)){try{$db->prepare('DELETE FROM mensajes WHERE id=?')->execute([$GLOBALS['pendiente']]);}catch(Throwable $e){}}
 $GLOBALS['pendiente']=null;
}
// Error "de la IA": mensaje claro + ayuda + detalle técnico. Nunca deja un mensaje a medias en la BD.
function fail_ia(string $codigo,string $mensaje,string $ayuda='',string $detalle='',int $status=502): never {
 limpiar_pendiente();error_log('FoxIA ['.$codigo.'] '.$mensaje.' '.$detalle);
 respond(['error'=>$mensaje,'codigo'=>$codigo,'ayuda'=>$ayuda,'detalle'=>$detalle],$status);
}
// Si PHP muere con un error fatal (tiempo máximo, memoria...), el navegador recibe un JSON y no una respuesta vacía.
register_shutdown_function(function(){
 $e=error_get_last();
 if($e&&in_array($e['type'],[E_ERROR,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR,E_PARSE],true)){
  limpiar_pendiente();error_log('FoxIA fatal: '.$e['message']);
  $tiempo=stripos($e['message'],'execution time')!==false;$mem=stripos($e['message'],'memory')!==false;
  if(!headers_sent()){http_response_code(500);header('Content-Type: application/json; charset=utf-8');}
  echo json_encode(['error'=>$tiempo?'PHP cortó la petición por tardar demasiado.':($mem?'PHP se quedó sin memoria al procesar la respuesta.':'PHP ha tenido un error fatal.'),
   'codigo'=>$tiempo?'php_tiempo':($mem?'php_memoria':'php_fatal'),
   'ayuda'=>$tiempo?'Sube max_execution_time en php.ini (o usa un modelo más pequeño) y reinicia Apache.':($mem?'Sube memory_limit en php.ini o prueba con un modelo más pequeño.':'Mira el registro de errores de PHP para ver la causa exacta.'),
   'detalle'=>$e['message']],JSON_UNESCAPED_UNICODE);
 }
});
function ollama(string $metodo,string $ruta,?array $payload,int $timeout): array {
 $ch=curl_init(OLLAMA_URL.$ruta);
 $o=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>$timeout];
 if($metodo==='POST'){$o[CURLOPT_POST]=true;$o[CURLOPT_POSTFIELDS]=json_encode($payload,JSON_UNESCAPED_UNICODE);$o[CURLOPT_HTTPHEADER]=['Content-Type: application/json'];}
 curl_setopt_array($ch,$o);
 $raw=curl_exec($ch);$errno=curl_errno($ch);$err=curl_error($ch);$status=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 $json=(is_string($raw)&&$raw!=='')?json_decode($raw,true):null;
 return ['raw'=>$raw,'errno'=>$errno,'err'=>$err,'status'=>$status,'json'=>is_array($json)?$json:null];
}
// Traduce cualquier fallo de Ollama a un mensaje que se entienda.
function explicar_ollama(array $r,string $modelo,int $timeout): never {
 $msg=(string)($r['json']['error']??'');$low=strtolower($msg);
 if($r['raw']===false||$r['errno']){
  if(in_array($r['errno'],[6,7],true))fail_ia('ollama_apagado','No se puede conectar con Ollama.','Comprueba que Ollama está abierto (icono en la bandeja del sistema) o ejecútalo con «ollama serve» y vuelve a intentarlo.',$r['err']);
  if($r['errno']===28)fail_ia('tiempo_agotado','Ollama tardó demasiado en responder (más de '.$timeout.' s).','Prueba con un modelo más pequeño o con una pregunta más corta.',$r['err'],504);
  fail_ia('ollama_conexion','Se perdió la conexión con Ollama.','Puede que Ollama se haya reiniciado o se haya quedado sin memoria. Vuelve a intentarlo.',$r['err'].' (curl '.$r['errno'].')');
 }
 if($r['status']===404||strpos($low,'not found')!==false)fail_ia('modelo_no_encontrado','El modelo «'.$modelo.'» no está descargado.','Descárgalo con «ollama pull '.$modelo.'» o elige otro en el selector de modelos.',$msg?:('HTTP '.$r['status']));
 if(strpos($low,'memory')!==false)fail_ia('sin_memoria','No hay memoria suficiente para cargar «'.$modelo.'».','Elige un modelo más pequeño o cierra otras aplicaciones para liberar memoria.',$msg);
 if(strpos($low,'support')!==false)fail_ia('modelo_incompatible','El modelo «'.$modelo.'» no sirve para generar texto.','Elige otro modelo en el selector.',$msg);
 if($r['json']===null)fail_ia('respuesta_invalida','Ollama devolvió una respuesta que FoxIA no entiende.','Reinicia Ollama y vuelve a intentarlo. Si pasa siempre, actualiza Ollama.','HTTP '.$r['status'].' · '.substr((string)$r['raw'],0,200));
 fail_ia('ollama_error','Ollama devolvió un error'.($r['status']?' (HTTP '.$r['status'].')':'').'.','Mira el detalle técnico; si no lo entiendes, reinicia Ollama y vuelve a intentarlo.',$msg?:('HTTP '.$r['status']));
}

try {
 $dir=dirname(__DIR__).'/data'; if(!is_dir($dir)) @mkdir($dir,0775,true);
 $db=new PDO('sqlite:'.$dir.'/foxia.db',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_TIMEOUT=>5]);
 $db->exec('PRAGMA foreign_keys=ON');
 $db->exec('CREATE TABLE IF NOT EXISTS usuarios (id INTEGER PRIMARY KEY, usuario TEXT, contrasena TEXT, nombre TEXT, apellidos TEXT, email TEXT, id_empresa INTEGER)');
 $db->exec('CREATE TABLE IF NOT EXISTS conversaciones (id INTEGER PRIMARY KEY, titulo TEXT, fecha TEXT, id_usuario INTEGER)');
 $db->exec('CREATE TABLE IF NOT EXISTS mensajes (id INTEGER PRIMARY KEY, mensaje TEXT, emisor TEXT, fecha TEXT, id_conversacion INTEGER)');
 $db->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_usuarios_usuario ON usuarios(usuario)');
 $db->exec('CREATE INDEX IF NOT EXISTS idx_conv_usuario ON conversaciones(id_usuario)');
 $db->exec('CREATE INDEX IF NOT EXISTS idx_msg_conv ON mensajes(id_conversacion,id)');
 $action=$_GET['accion']??$_POST['accion']??'';
 if ($_SERVER['REQUEST_METHOD']!=='POST' && $action!=='sesion') fail('Método no permitido',405);
 $body=json_decode(file_get_contents('php://input'),true); if(!is_array($body))$body=$_POST;
 if($action==='sesion') {respond(['usuario'=>isset($_SESSION['uid'])?['id'=>$_SESSION['uid'],'nombre'=>$_SESSION['nombre']]:null,'csrf'=>$_SESSION['csrf']??null]);}
 if($action==='registro') {
  $usuario=trim((string)($body['usuario']??'')); $nombre=trim((string)($body['nombre']??'')); $email=trim((string)($body['email']??'')); $pass=(string)($body['contrasena']??'');
  if(!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/',$usuario))fail('Usuario: entre 3 y 40 caracteres (letras, números, _, . o -)');
  if(mb_strlen($nombre)>100 || !$nombre)fail('Indica un nombre válido');
  if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254)fail('Correo no válido');
  if(strlen($pass)<10||strlen($pass)>256)fail('La contraseña debe tener entre 10 y 256 caracteres');
  $q=$db->prepare('INSERT INTO usuarios(usuario,contrasena,nombre,email) VALUES(?,?,?,?)');
  try{$q->execute([$usuario,password_hash($pass,PASSWORD_DEFAULT),$nombre,$email]);}catch(PDOException $e){if($e->getCode()==='23000')fail('El nombre de usuario ya existe',409);throw $e;}
  session_regenerate_id(true); $_SESSION=['uid'=>(int)$db->lastInsertId(),'nombre'=>$nombre,'csrf'=>bin2hex(random_bytes(24))]; respond(['usuario'=>['id'=>$_SESSION['uid'],'nombre'=>$nombre],'csrf'=>$_SESSION['csrf']]);
 }
 if($action==='login') {
  $q=$db->prepare('SELECT * FROM usuarios WHERE usuario=?');$q->execute([trim((string)($body['usuario']??''))]);$u=$q->fetch();
  if(!$u || !password_verify((string)($body['contrasena']??''),(string)$u['contrasena']))fail('Credenciales incorrectas',401);
  session_regenerate_id(true);$_SESSION=['uid'=>(int)$u['id'],'nombre'=>$u['nombre']?:$u['usuario'],'csrf'=>bin2hex(random_bytes(24))];respond(['usuario'=>['id'=>$_SESSION['uid'],'nombre'=>$_SESSION['nombre']],'csrf'=>$_SESSION['csrf']]);
 }
 if(!isset($_SESSION['uid']))fail('Debes iniciar sesión',401);
 if(!hash_equals($_SESSION['csrf']??'',(string)($_SERVER['HTTP_X_CSRF_TOKEN']??'')))fail('Token de sesión incorrecto',403);
 $uid=(int)$_SESSION['uid'];
 if($action==='logout'){$_SESSION=[];session_destroy();respond(['ok'=>true]);}
 if($action==='listar'){
  $q=$db->prepare('SELECT c.id,c.titulo,c.fecha,(SELECT MAX(m.id) FROM mensajes m WHERE m.id_conversacion=c.id) AS ultimo FROM conversaciones c WHERE c.id_usuario=? ORDER BY COALESCE(ultimo,0) DESC,c.id DESC');$q->execute([$uid]);respond(['conversaciones'=>$q->fetchAll()]);
 }
 if($action==='crear'){$q=$db->prepare('INSERT INTO conversaciones(titulo,fecha,id_usuario) VALUES(?,?,?)');$q->execute(['Nueva conversación',date('c'),$uid]);respond(['id'=>(int)$db->lastInsertId()]);}
 if($action==='modelos'){
  $r=ollama('GET','/api/tags',null,6);
  if($r['raw']===false||$r['errno']||$r['status']!==200||!isset($r['json']['models'])||!is_array($r['json']['models']))explicar_ollama($r,MODELO_DEFECTO,6);
  $lista=[];
  foreach($r['json']['models'] as $m){
   $nombre=(string)($m['name']??$m['model']??'');if($nombre==='')continue;
   $fam=strtolower((string)($m['details']['family']??''));
   if(preg_match('/embed/i',$nombre)||in_array($fam,['bert','nomic-bert','xlm-roberta'],true))continue; // modelos de embeddings: no chatean
   $lista[]=['nombre'=>$nombre,'tamano'=>(int)($m['size']??0),'parametros'=>(string)($m['details']['parameter_size']??''),'cuantizacion'=>(string)($m['details']['quantization_level']??'')];
  }
  usort($lista,fn($a,$b)=>strcmp($a['nombre'],$b['nombre']));
  respond(['modelos'=>$lista,'defecto'=>MODELO_DEFECTO]);
 }
 $id=filter_var($body['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)fail('Conversación no válida');
 $q=$db->prepare('SELECT id,titulo FROM conversaciones WHERE id=? AND id_usuario=?');$q->execute([$id,$uid]);$conv=$q->fetch();if(!$conv)fail('Conversación no encontrada',404);
 if($action==='mensajes'){$q=$db->prepare('SELECT id,mensaje,emisor,fecha FROM mensajes WHERE id_conversacion=? ORDER BY id');$q->execute([$id]);respond(['mensajes'=>$q->fetchAll(),'titulo'=>$conv['titulo']]);}
 if($action==='renombrar'){$titulo=trim((string)($body['titulo']??''));if(!$titulo||mb_strlen($titulo)>100)fail('Título no válido');$db->prepare('UPDATE conversaciones SET titulo=? WHERE id=?')->execute([$titulo,$id]);respond(['ok'=>true]);}
 if($action==='eliminar'){$db->beginTransaction();$db->prepare('DELETE FROM mensajes WHERE id_conversacion=?')->execute([$id]);$db->prepare('DELETE FROM conversaciones WHERE id=? AND id_usuario=?')->execute([$id,$uid]);$db->commit();respond(['ok'=>true]);}
 if($action==='enviar'){
  @set_time_limit(0);ignore_user_abort(true); // sin límite de PHP mientras el modelo piensa (en Windows el límite cuenta el tiempo real)
  $mensaje=trim((string)($body['mensaje']??''));if(!$mensaje||mb_strlen($mensaje)>12000)fail('Mensaje vacío o demasiado largo');
  $modelo=trim((string)($body['modelo']??''));if($modelo===''||!preg_match('/^[A-Za-z0-9][A-Za-z0-9._:\/@-]{0,119}$/',$modelo))$modelo=MODELO_DEFECTO;
  $db->prepare('INSERT INTO mensajes(mensaje,emisor,fecha,id_conversacion) VALUES(?,?,?,?)')->execute([$mensaje,'usuario',date('U'),$id]);
  $GLOBALS['pendiente']=(int)$db->lastInsertId();
  $q=$db->prepare('SELECT mensaje,emisor FROM mensajes WHERE id_conversacion=? ORDER BY id DESC LIMIT 12');$q->execute([$id]);$hist=array_reverse($q->fetchAll());
  $contexto='';foreach($hist as $m)$contexto.=($m['emisor']==='usuario'?'Usuario':'Asistente').': '.$m['mensaje']."\n";$contexto.='Asistente: ';
  $payload=['model'=>$modelo,'system'=>"Te llamas FoxIA, un asistente amable y cercano. Responde en el idioma del usuario, con claridad y concisión. Usa Markdown cuando ayude a leer mejor: títulos cortos, listas, **negritas** para lo importante y bloques de código con su lenguaje.",'prompt'=>$contexto,'stream'=>false];
  $r=ollama('POST','/api/generate',$payload,OLLAMA_TIMEOUT);
  if($r['raw']===false||$r['errno']||$r['status']!==200||!isset($r['json']['response'])||!is_string($r['json']['response']))explicar_ollama($r,$modelo,OLLAMA_TIMEOUT);
  $respuesta=$r['json']['response'];
  $respuesta=trim((string)(preg_replace('#<think>.*?</think>#s','',$respuesta)??$respuesta)); // modelos de razonamiento: quitamos su "pensamiento"
  if($respuesta==='')fail_ia('respuesta_vacia','El modelo «'.$modelo.'» devolvió una respuesta vacía.','Vuelve a intentarlo o prueba con otro modelo.');
  $db->prepare('INSERT INTO mensajes(mensaje,emisor,fecha,id_conversacion) VALUES(?,?,?,?)')->execute([$respuesta,'ia',date('U'),$id]);
  $GLOBALS['pendiente']=null;
  if($conv['titulo']==='Nueva conversación'){$titulo=mb_substr(preg_replace('/\s+/u',' ',$mensaje),0,65);$db->prepare('UPDATE conversaciones SET titulo=? WHERE id=?')->execute([$titulo,$id]);}
  respond(['respuesta'=>$respuesta,'modelo'=>$modelo]);
 }
 fail('Acción desconocida',404);
}catch(Throwable $e){limpiar_pendiente();error_log('FoxIA: '.$e->getMessage());respond(['error'=>'Error interno del servidor.','codigo'=>'error_interno','ayuda'=>'Mira el registro de errores de PHP para ver la causa exacta.','detalle'=>get_class($e).': '.$e->getMessage()],500);}
