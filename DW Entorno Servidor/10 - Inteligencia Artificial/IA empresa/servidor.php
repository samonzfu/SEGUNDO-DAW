<?php
header('Content-Type: application/json; charset=utf-8');

// Responde siempre en JSON
function responder($datos, $codigo = 200) {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

// Configuración de conexión a MySQL (para phpMyAdmin)
$host = 'localhost';
$dbname = 'empresa_ia';
$username = 'root'; // Cambia esto si tu usuario de XAMPP es diferente
$password = '';     // Cambia esto si tienes contraseña

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    responder(['error' => 'Error de conexión: ' . $e->getMessage()], 500);
}

// De momento no hay login: todo se guarda para el primer usuario (Sara)
$id_usuario = 1;

$accion = $_GET['accion'] ?? 'enviar';

// ---------- Historial: lista de conversaciones del usuario ----------
if ($accion == 'listar') {
    $consulta = $db->prepare("
        SELECT id, titulo, fecha
        FROM conversaciones
        WHERE id_usuario = ?
        ORDER BY id DESC
    ");
    $consulta->execute([$id_usuario]);
    responder($consulta->fetchAll(PDO::FETCH_ASSOC));
}

// ---------- Abrir una conversación: título y todos sus mensajes ----------
if ($accion == 'abrir') {
    $id = (int) ($_GET['id'] ?? 0);

    $consulta = $db->prepare("SELECT titulo FROM conversaciones WHERE id = ? AND id_usuario = ?");
    $consulta->execute([$id, $id_usuario]);
    $conversacion = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$conversacion) {
        responder(['error' => 'Conversación no encontrada.'], 404);
    }

    $consulta = $db->prepare("
        SELECT mensaje, emisor
        FROM mensajes
        WHERE id_conversacion = ?
        ORDER BY id ASC
    ");
    $consulta->execute([$id]);

    responder([
        'titulo' => $conversacion['titulo'],
        'mensajes' => $consulta->fetchAll(PDO::FETCH_ASSOC)
    ]);
}

// ---------- Enviar un mensaje a meerkatIA ----------
$mensaje = trim($_POST['mensaje'] ?? '');

if ($mensaje === '') {
    responder(['error' => 'No se ha proporcionado ningún mensaje.'], 400);
}

$id_conversacion = (int) ($_POST['conversacion'] ?? 0);

if ($id_conversacion > 0) {
    // Compruebo que la conversación existe y es del usuario
    $consulta = $db->prepare("SELECT titulo FROM conversaciones WHERE id = ? AND id_usuario = ?");
    $consulta->execute([$id_conversacion, $id_usuario]);
    $conversacion = $consulta->fetch(PDO::FETCH_ASSOC);
    if (!$conversacion) {
        responder(['error' => 'Conversación no encontrada.'], 404);
    }
    $titulo = $conversacion['titulo'];
} else {
    // Conversación nueva: el título son las primeras letras del primer mensaje
    $titulo = mb_substr($mensaje, 0, 40);
    if (mb_strlen($mensaje) > 40) {
        $titulo .= '…';
    }
    $db->prepare("
        INSERT INTO conversaciones
        (titulo, fecha, id_usuario)
        VALUES (?, ?, ?)
    ")->execute([$titulo, date('U'), $id_usuario]);
    $id_conversacion = (int) $db->lastInsertId();
}

// Guardar mensaje del usuario
$db->prepare("
    INSERT INTO mensajes
    (mensaje, emisor, fecha, id_conversacion)
    VALUES (?, ?, ?, ?)
")->execute([$mensaje, 'usuario', date('U'), $id_conversacion]);

// Recuperar los últimos 6 mensajes (Usando 'id' en lugar de 'rowid' para MySQL)
$consulta = $db->prepare("
    SELECT mensaje, emisor
    FROM mensajes
    WHERE id_conversacion = ?
    ORDER BY id DESC
    LIMIT 6
");
$consulta->execute([$id_conversacion]);

$mensajes = array_reverse($consulta->fetchAll(PDO::FETCH_ASSOC));

// Prompt del sistema
$systemprompt = "
Responde a lo que se te va a preguntar, pero:
1.-No puedes hablar de política (IMPORTANTE).
Si alguien pregunta sobre política, declina responder.
2.-Resume.
3.-Te llamas meerkatIA. Si te preguntan quién eres, di que eres meerkatIA, el asistente virtual de la empresa.
";

// Construir contexto
$contexto = "";

foreach ($mensajes as $m) {
    $rol = $m['emisor'] == 'usuario' ? 'Usuario' : 'Asistente';
    $contexto .= $rol . ": " . $m['mensaje'] . "\n";
}

$contexto .= "Asistente: ";

// Enviar a Ollama
$datos = [
    "model" => "granite4.1:8b",
    "system" => $systemprompt,
    "prompt" => $contexto,
    "stream" => false
];

$curl = curl_init("http://localhost:11434/api/generate");

curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($datos));
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
curl_setopt($curl, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$respuesta_json = curl_exec($curl);
curl_close($curl);

$respuesta = json_decode($respuesta_json, true);
$texto_respuesta = $respuesta["response"] ?? "Error al conectar con Ollama.";

// Guardar respuesta de la IA
$db->prepare("
    INSERT INTO mensajes
    (mensaje, emisor, fecha, id_conversacion)
    VALUES (?, ?, ?, ?)
")->execute([
    $texto_respuesta,
    'ia',
    date('U'),
    $id_conversacion
]);

responder([
    'id_conversacion' => $id_conversacion,
    'titulo' => $titulo,
    'respuesta' => $texto_respuesta
]);
