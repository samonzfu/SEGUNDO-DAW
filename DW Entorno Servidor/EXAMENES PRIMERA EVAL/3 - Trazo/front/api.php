<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
function responder($datos, $codigo=200){http_response_code($codigo);echo json_encode($datos,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);exit;}
function tipoImagen($archivo,$maximoMb){
 $tipos=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
 if($archivo['error']!==UPLOAD_ERR_OK)responder(['error'=>in_array($archivo['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'La imagen supera el tamaño máximo permitido':'No se pudo subir la imagen'],400);
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
 if(!isset($tipos[$mime]))responder(['error'=>'La imagen debe ser JPG, PNG, WebP o GIF'],415);
 if($archivo['size']>$maximoMb*1048576)responder(['error'=>'La imagen supera los '.$maximoMb.' MB'],413);
 return $tipos[$mime];
}
function guardarImagen($archivo,$extension){
 $carpeta=__DIR__.'/uploads';if(!is_dir($carpeta))mkdir($carpeta,0755,true);
 $nombre=bin2hex(random_bytes(16)).'.'.$extension;
 if(!move_uploaded_file($archivo['tmp_name'],$carpeta.'/'.$nombre))responder(['error'=>'No se pudo guardar la imagen'],500);
 return $nombre;
}
function borrarArchivo($nombre){if($nombre&&preg_match('/^[a-f0-9]{32}\.(jpg|png|webp|gif|mp4|webm)$/',(string)$nombre))@unlink(__DIR__.'/uploads/'.$nombre);}
try {
$db=new PDO('sqlite:'.__DIR__.'/../red.db');$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);$db->exec('PRAGMA foreign_keys=ON');
$accion=$_GET['accion']??'publicaciones';$id=(int)($_SESSION['usuario_id']??0);
$entrada=json_decode(file_get_contents('php://input'),true)??[];if($_POST)$entrada=$_POST;
$disciplinas=['Pintura','Ilustración','Fotografía','Escultura','Música','Danza','Teatro','Cine y audiovisual','Literatura','Diseño gráfico','Arte digital','Cerámica','Otra'];
if($accion==='registro'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 $nombre=trim((string)($entrada['nombre']??''));$apellidos=trim((string)($entrada['apellidos']??''));
 $email=trim((string)($entrada['email']??''));$usuario=trim((string)($entrada['usuario']??''));
 $clave=(string)($entrada['contrasena']??'');$publico=($entrada['perfil_publico']??false)===true?1:0;
 if(mb_strlen($nombre)<2||mb_strlen($nombre)>100||mb_strlen($apellidos)<2||mb_strlen($apellidos)>150) responder(['error'=>'Indica nombre y apellidos válidos'],422);
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>254) responder(['error'=>'Correo electrónico no válido'],422);
 if(!preg_match('/^[a-zA-Z0-9_.-]{3,40}$/D',$usuario)) responder(['error'=>'Usuario: 3-40 caracteres, letras, números, punto, guion o guion bajo'],422);
 if(strlen($clave)<10||strlen($clave)>200) responder(['error'=>'La contraseña debe tener entre 10 y 200 caracteres'],422);
 $s=$db->prepare('SELECT 1 FROM personas WHERE usuario=? OR email=? LIMIT 1');$s->execute([$usuario,$email]);
 if($s->fetchColumn()) responder(['error'=>'El usuario o correo ya está registrado'],409);
 try{
  $s=$db->prepare('INSERT INTO personas(nombre,apellidos,email,usuario,contrasena,perfil_publico) VALUES(?,?,?,?,?,?)');
  $s->execute([$nombre,$apellidos,$email,$usuario,password_hash($clave,PASSWORD_DEFAULT),$publico]);
 }catch(PDOException $e){if(str_contains($e->getMessage(),'UNIQUE'))responder(['error'=>'El usuario o correo ya está registrado'],409);throw $e;}
 session_regenerate_id(true);$_SESSION['usuario_id']=(int)$db->lastInsertId();responder(['ok'=>true],201);
}
if($accion==='login'){
 $s=$db->prepare('SELECT id,contrasena FROM personas WHERE usuario=:u');$s->execute([':u'=>trim($entrada['usuario']??'')]);$p=$s->fetch(PDO::FETCH_ASSOC);
 $clave=(string)($entrada['contrasena']??'');
 if(!$p || !(password_verify($clave,$p['contrasena']) || (hash_equals($p['contrasena'],$clave) && !password_get_info($p['contrasena'])['algo']))) responder(['error'=>'Credenciales incorrectas'],401);
 session_regenerate_id(true);$_SESSION['usuario_id']=(int)$p['id'];responder(['ok'=>true]);
}
if($accion==='logout'){$_SESSION=[];session_destroy();responder(['ok'=>true]);}
if($accion==='sesion')responder(['autenticado'=>$id>0]);
if($accion==='publicaciones' || $accion==='comentarios'){
 if($accion==='publicaciones'){
  $offset=max(0,(int)($_GET['offset']??0));$limite=min(50,max(1,(int)($_GET['limite']??10)));
  $filtro=$id&&($_GET['vista']??'')==='siguiendo' ? 'EXISTS(SELECT 1 FROM conexiones c WHERE c.id_persona_origen=:id AND c.id_persona_destino=p.id_persona)' : ($id ? '(p.id_persona=:id OR EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=:id AND c.id_persona_destino=p.id_persona) OR (c.id_persona_destino=:id AND c.id_persona_origen=p.id_persona)))' : 'u.perfil_publico=1');
  $s=$db->prepare('SELECT p.id,p.id_persona,p.fecha,p.contenidos,p.medio,u.nombre,u.apellidos,u.avatar,(SELECT COUNT(*) FROM comentarios c WHERE c.id_post=p.id) AS num_comentarios,(SELECT COUNT(*) FROM reacciones r WHERE r.id_post=p.id AND r.tipo=\'me_gusta\') AS num_me_gusta,EXISTS(SELECT 1 FROM reacciones r WHERE r.id_post=p.id AND r.id_persona=:yo AND r.tipo=\'me_gusta\') AS me_gusta_yo FROM publicaciones p JOIN personas u ON u.id=p.id_persona WHERE '.$filtro.' ORDER BY p.fecha DESC,p.id DESC LIMIT :limite OFFSET :offset');
  if($id)$s->bindValue(':id',$id,PDO::PARAM_INT);
  $s->bindValue(':yo',$id,PDO::PARAM_INT);$s->bindValue(':limite',$limite,PDO::PARAM_INT);$s->bindValue(':offset',$offset,PDO::PARAM_INT);$s->execute();responder($s->fetchAll(PDO::FETCH_ASSOC));
 }
 $post=(int)($_GET['post']??0);
 $filtro=$id ? '(p.id_persona=:id OR EXISTS(SELECT 1 FROM conexiones x WHERE (x.id_persona_origen=:id AND x.id_persona_destino=p.id_persona) OR (x.id_persona_destino=:id AND x.id_persona_origen=p.id_persona)))' : 'u.perfil_publico=1';
 $s=$db->prepare('SELECT c.id,c.contenido,c.fecha,a.id AS id_persona,a.nombre,a.apellidos,a.avatar FROM comentarios c JOIN personas a ON a.id=c.id_persona JOIN publicaciones p ON p.id=c.id_post JOIN personas u ON u.id=p.id_persona WHERE p.id=:post AND '.$filtro.' ORDER BY c.fecha,c.id');
 $s->bindValue(':post',$post,PDO::PARAM_INT);if($id)$s->bindValue(':id',$id,PDO::PARAM_INT);$s->execute();responder($s->fetchAll(PDO::FETCH_ASSOC));
}
if($accion==='artista'){
 $s=$db->prepare('SELECT u.id,u.nombre,u.apellidos,u.usuario,u.avatar,u.banner,u.bio,u.disciplina,u.web,u.perfil_publico,(SELECT COUNT(*) FROM conexiones WHERE id_persona_origen=u.id) AS siguiendo,(SELECT COUNT(*) FROM conexiones WHERE id_persona_destino=u.id) AS seguidores,(SELECT COUNT(*) FROM publicaciones WHERE id_persona=u.id AND medio IS NOT NULL AND length(medio)>0) AS trabajos,EXISTS(SELECT 1 FROM conexiones c WHERE c.id_persona_origen=:yo AND c.id_persona_destino=u.id) AS yo_sigo,EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=:yo AND c.id_persona_destino=u.id) OR (c.id_persona_destino=:yo AND c.id_persona_origen=u.id)) AS conectado FROM personas u WHERE u.id=:otro');
 $s->bindValue(':yo',$id,PDO::PARAM_INT);$s->bindValue(':otro',(int)($_GET['id']??0),PDO::PARAM_INT);$s->execute();$a=$s->fetch(PDO::FETCH_ASSOC);
 if(!$a)responder(['error'=>'Artista no encontrado'],404);
 $esYo=$id>0&&(int)$a['id']===$id;
 if($esYo||$a['perfil_publico']||$a['conectado']){unset($a['perfil_publico'],$a['conectado']);$a['privado']=false;}
 else $a=['id'=>$a['id'],'nombre'=>$a['nombre'],'apellidos'=>$a['apellidos'],'usuario'=>$a['usuario'],'avatar'=>$a['avatar'],'yo_sigo'=>$a['yo_sigo'],'privado'=>true];
 $a['es_yo']=$esYo;responder($a);
}
if($accion==='trabajos'){
 $offset=max(0,(int)($_GET['offset']??0));$limite=min(30,max(1,(int)($_GET['limite']??12)));
 $s=$db->prepare('SELECT p.id,p.fecha,p.contenidos,p.medio,(SELECT COUNT(*) FROM reacciones r WHERE r.id_post=p.id AND r.tipo=\'me_gusta\') AS num_me_gusta,(SELECT COUNT(*) FROM comentarios c WHERE c.id_post=p.id) AS num_comentarios FROM publicaciones p JOIN personas u ON u.id=p.id_persona WHERE p.id_persona=:otro AND p.medio IS NOT NULL AND length(p.medio)>0 AND (p.id_persona=:yo OR u.perfil_publico=1 OR EXISTS(SELECT 1 FROM conexiones x WHERE (x.id_persona_origen=:yo AND x.id_persona_destino=p.id_persona) OR (x.id_persona_destino=:yo AND x.id_persona_origen=p.id_persona))) ORDER BY p.fecha DESC,p.id DESC LIMIT :limite OFFSET :offset');
 $s->bindValue(':otro',(int)($_GET['id']??0),PDO::PARAM_INT);$s->bindValue(':yo',$id,PDO::PARAM_INT);$s->bindValue(':limite',$limite,PDO::PARAM_INT);$s->bindValue(':offset',$offset,PDO::PARAM_INT);$s->execute();responder($s->fetchAll(PDO::FETCH_ASSOC));
}
if(!$id)responder(['error'=>'No autenticado'],401);
if($accion==='privacidad'){
 $valor=$entrada['publico']??null;if(!in_array($valor,[0,1,true,false],true))responder(['error'=>'Valor no válido'],400);
 $s=$db->prepare('UPDATE personas SET perfil_publico=? WHERE id=?');$s->execute([(int)(bool)$valor,$id]);responder(['ok'=>true]);
}
if($accion==='perfil'){$s=$db->prepare('SELECT id,nombre,apellidos,email,usuario,perfil_publico,avatar,banner,bio,disciplina,web,(SELECT COUNT(*) FROM conexiones WHERE id_persona_origen=personas.id) AS siguiendo,(SELECT COUNT(*) FROM conexiones WHERE id_persona_destino=personas.id) AS seguidores,(SELECT COUNT(*) FROM publicaciones WHERE id_persona=personas.id AND medio IS NOT NULL AND length(medio)>0) AS trabajos FROM personas WHERE id=?');$s->execute([$id]);responder($s->fetch(PDO::FETCH_ASSOC));}
if($accion==='usuarios'){
 $q=trim($_GET['q']??'');$s=$db->prepare('SELECT p.id,p.nombre,p.apellidos,p.usuario,p.avatar,p.disciplina,EXISTS(SELECT 1 FROM conexiones s WHERE s.id_persona_origen=:id AND s.id_persona_destino=p.id) AS siguiendo, EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=:id AND c.id_persona_destino=p.id) OR (c.id_persona_destino=:id AND c.id_persona_origen=p.id)) AS conectado FROM personas p WHERE p.id<>:id AND (p.nombre LIKE :q OR p.apellidos LIKE :q OR p.usuario LIKE :q) ORDER BY siguiendo DESC,conectado DESC,p.nombre,p.apellidos LIMIT 100');$s->execute([':id'=>$id,':q'=>'%'.$q.'%']);responder($s->fetchAll(PDO::FETCH_ASSOC));
}
if($accion==='conectar'||$accion==='seguir'){
 $otro=(int)($entrada['id']??0);if(!$otro||$otro===$id)responder(['error'=>'Usuario inválido'],400);
 $s=$db->prepare('SELECT 1 FROM personas WHERE id=?');$s->execute([$otro]);if(!$s->fetchColumn())responder(['error'=>'Usuario inexistente'],404);
 $s=$db->prepare('INSERT OR IGNORE INTO conexiones(id_persona_origen,id_persona_destino) VALUES(?,?)');$s->execute([$id,$otro]);responder(['ok'=>true]);
}
if($accion==='publicaciones'){
 $offset=max(0,(int)($_GET['offset']??0));$limite=min(50,max(1,(int)($_GET['limite']??10)));
 $s=$db->prepare('SELECT p.id,p.id_persona,p.fecha,p.contenidos,u.nombre,u.apellidos,(SELECT COUNT(*) FROM comentarios c WHERE c.id_post=p.id) AS num_comentarios FROM publicaciones p JOIN personas u ON u.id=p.id_persona WHERE p.id_persona=:id OR EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=:id AND c.id_persona_destino=p.id_persona) OR (c.id_persona_destino=:id AND c.id_persona_origen=p.id_persona)) ORDER BY p.fecha DESC,p.id DESC LIMIT :limite OFFSET :offset');
 $s->bindValue(':id',$id,PDO::PARAM_INT);$s->bindValue(':limite',$limite,PDO::PARAM_INT);$s->bindValue(':offset',$offset,PDO::PARAM_INT);$s->execute();responder($s->fetchAll(PDO::FETCH_ASSOC));
}
if($accion==='comentarios'){
 $post=(int)($_GET['post']??0);$s=$db->prepare('SELECT c.id,c.contenido,c.fecha,u.nombre,u.apellidos FROM comentarios c JOIN personas u ON u.id=c.id_persona WHERE c.id_post=? AND EXISTS(SELECT 1 FROM publicaciones p WHERE p.id=c.id_post AND (p.id_persona=? OR EXISTS(SELECT 1 FROM conexiones x WHERE (x.id_persona_origen=? AND x.id_persona_destino=p.id_persona) OR (x.id_persona_destino=? AND x.id_persona_origen=p.id_persona)))) ORDER BY c.fecha,c.id');$s->execute([$post,$id,$id,$id]);responder($s->fetchAll(PDO::FETCH_ASSOC));
}
if($accion==='dejar_de_seguir'){
 $otro=(int)($entrada['id']??0);
 $s=$db->prepare('DELETE FROM conexiones WHERE id_persona_origen=? AND id_persona_destino=?');$s->execute([$id,$otro]);responder(['ok'=>true]);
}
if($accion==='perfil_editar'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 if(!$_POST&&!$_FILES&&(int)($_SERVER['CONTENT_LENGTH']??0)>0) responder(['error'=>'La imagen supera el tamaño máximo permitido por el servidor'],413);
 $nombre=trim((string)($entrada['nombre']??''));$apellidos=trim((string)($entrada['apellidos']??''));$disciplina=trim((string)($entrada['disciplina']??''));$bio=trim((string)($entrada['bio']??''));$web=trim((string)($entrada['web']??''));
 if(mb_strlen($nombre)<2||mb_strlen($nombre)>100||mb_strlen($apellidos)<2||mb_strlen($apellidos)>150) responder(['error'=>'Indica nombre y apellidos válidos'],422);
 if($disciplina!==''&&!in_array($disciplina,$disciplinas,true)) responder(['error'=>'Disciplina no válida'],400);
 if(mb_strlen($bio)>300) responder(['error'=>'La biografía no puede superar los 300 caracteres'],400);
 if($web!==''&&(strlen($web)>200||!preg_match('~^https?://~i',$web)||!filter_var($web,FILTER_VALIDATE_URL))) responder(['error'=>'El enlace debe empezar por http:// o https://'],400);
 $s=$db->prepare('SELECT avatar,banner FROM personas WHERE id=?');$s->execute([$id]);$img=$s->fetch(PDO::FETCH_ASSOC);
 $tipos=[];
 foreach(['avatar','banner'] as $campo){$f=$_FILES[$campo]??null;if($f&&$f['error']!==UPLOAD_ERR_NO_FILE)$tipos[$campo]=tipoImagen($f,5);}
 foreach(['avatar','banner'] as $campo){
  if(isset($tipos[$campo])){$nuevo=guardarImagen($_FILES[$campo],$tipos[$campo]);borrarArchivo($img[$campo]);$img[$campo]=$nuevo;}
  elseif(($entrada['quitar_'.$campo]??'')==='1'){borrarArchivo($img[$campo]);$img[$campo]=null;}
 }
 $s=$db->prepare('UPDATE personas SET nombre=?,apellidos=?,disciplina=?,bio=?,web=?,avatar=?,banner=? WHERE id=?');
 $s->execute([$nombre,$apellidos,$disciplina!==''?$disciplina:null,$bio!==''?$bio:null,$web!==''?$web:null,$img['avatar'],$img['banner'],$id]);responder(['ok'=>true]);
}
if($accion==='publicar'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 if(!$_POST&&!$_FILES&&(int)($_SERVER['CONTENT_LENGTH']??0)>0) responder(['error'=>'El archivo supera el tamaño máximo permitido por el servidor'],413);
 $texto=trim((string)($entrada['contenido']??''));$disciplina=trim((string)($entrada['disciplina']??''));
 $archivo=$_FILES['medio']??null;$hayArchivo=$archivo&&$archivo['error']!==UPLOAD_ERR_NO_FILE;
 if(mb_strlen($texto)>3000)responder(['error'=>'Publicación demasiado larga (máximo 3000 caracteres)'],400);
 if($texto===''&&!$hayArchivo)responder(['error'=>'Escribe algo o adjunta una foto o un vídeo'],400);
 if($disciplina!==''&&!in_array($disciplina,$disciplinas,true))responder(['error'=>'Disciplina no válida'],400);
 $medio=null;
 if($hayArchivo){
  if($archivo['error']!==UPLOAD_ERR_OK)responder(['error'=>in_array($archivo['error'],[UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE],true)?'El archivo supera el tamaño máximo permitido':'No se pudo subir el archivo'],400);
  $tipos=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','video/mp4'=>'mp4','video/x-m4v'=>'mp4','video/webm'=>'webm'];
  $mime=(new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
  if(!isset($tipos[$mime]))responder(['error'=>'Formato no admitido (JPG, PNG, WebP, GIF, MP4 o WebM)'],415);
  $maximo=(str_starts_with($mime,'video/')?50:10)*1048576;
  if($archivo['size']>$maximo)responder(['error'=>'El archivo supera el máximo permitido (imágenes 10 MB, vídeos 50 MB)'],413);
  $carpeta=__DIR__.'/uploads';if(!is_dir($carpeta))mkdir($carpeta,0755,true);
  $medio=bin2hex(random_bytes(16)).'.'.$tipos[$mime];
  if(!move_uploaded_file($archivo['tmp_name'],$carpeta.'/'.$medio))responder(['error'=>'No se pudo guardar el archivo'],500);
 }
 $s=$db->prepare('INSERT INTO publicaciones(id_persona,contenidos,medio) VALUES(?,?,?)');$s->execute([$id,($disciplina!==''?'['.$disciplina.'] ':'').$texto,$medio]);responder(['ok'=>true],201);
}
if($accion==='megusta'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 $post=(int)($entrada['post']??0);
 $s=$db->prepare('SELECT 1 FROM publicaciones p WHERE p.id=? AND (p.id_persona=? OR EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=? AND c.id_persona_destino=p.id_persona) OR (c.id_persona_destino=? AND c.id_persona_origen=p.id_persona)))');$s->execute([$post,$id,$id,$id]);if(!$s->fetchColumn())responder(['error'=>'Publicación no disponible'],403);
 $s=$db->prepare('DELETE FROM reacciones WHERE id_post=? AND id_persona=? AND tipo=\'me_gusta\'');$s->execute([$post,$id]);$activo=$s->rowCount()===0;
 if($activo){$s=$db->prepare('INSERT OR IGNORE INTO reacciones(id_post,id_persona,tipo) VALUES(?,?,\'me_gusta\')');$s->execute([$post,$id]);}
 $s=$db->prepare('SELECT COUNT(*) FROM reacciones WHERE id_post=? AND tipo=\'me_gusta\'');$s->execute([$post]);
 responder(['ok'=>true,'me_gusta_yo'=>$activo,'num_me_gusta'=>(int)$s->fetchColumn()]);
}
if($accion==='eliminar_publicacion'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 $post=(int)($entrada['id']??0);
 $s=$db->prepare('SELECT id_persona,medio FROM publicaciones WHERE id=?');$s->execute([$post]);$fila=$s->fetch(PDO::FETCH_ASSOC);
 if(!$fila)responder(['error'=>'Publicación no encontrada'],404);
 if((int)$fila['id_persona']!==$id)responder(['error'=>'Solo puedes eliminar tus propias publicaciones'],403);
 $db->beginTransaction();
 foreach(['reacciones','comentarios'] as $tabla){$s=$db->prepare('DELETE FROM '.$tabla.' WHERE id_post=?');$s->execute([$post]);}
 $s=$db->prepare('DELETE FROM publicaciones WHERE id=?');$s->execute([$post]);
 $db->commit();borrarArchivo($fila['medio']);responder(['ok'=>true]);
}
if($accion==='eliminar_comentario'){
 if($_SERVER['REQUEST_METHOD']!=='POST') responder(['error'=>'Método no permitido'],405);
 $s=$db->prepare('DELETE FROM comentarios WHERE id=? AND id_persona=?');$s->execute([(int)($entrada['id']??0),$id]);
 if($s->rowCount()===0)responder(['error'=>'No puedes eliminar este comentario'],403);responder(['ok'=>true]);
}
if($accion==='comentar'){
 $post=(int)($entrada['post']??0);$contenido=trim((string)($entrada['contenido']??''));if(!$contenido||mb_strlen($contenido)>3000)responder(['error'=>'Comentario vacío o demasiado largo'],400);
 $s=$db->prepare('SELECT 1 FROM publicaciones p WHERE p.id=? AND (p.id_persona=? OR EXISTS(SELECT 1 FROM conexiones c WHERE (c.id_persona_origen=? AND c.id_persona_destino=p.id_persona) OR (c.id_persona_destino=? AND c.id_persona_origen=p.id_persona)))');$s->execute([$post,$id,$id,$id]);if(!$s->fetchColumn())responder(['error'=>'Publicación no disponible'],403);
 $s=$db->prepare('INSERT INTO comentarios(id_post,id_persona,contenido) VALUES(?,?,?)');$s->execute([$post,$id,$contenido]);responder(['ok'=>true]);
}
responder(['error'=>'Acción desconocida'],404);
}catch(Throwable $e){error_log($e);responder(['error'=>'Error del servidor. Comprueba la base de datos y la migración.'],500);}
