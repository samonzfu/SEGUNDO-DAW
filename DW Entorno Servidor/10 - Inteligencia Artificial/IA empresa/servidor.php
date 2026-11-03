<?php
// Configuración de conexión a MySQL (para phpMyAdmin)
$host = 'localhost';
$dbname = 'empresa_ia';
$username = 'root'; // Cambia esto si tu usuario de XAMPP es diferente
$password = '';     // Cambia esto si tienes contraseña

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

$id_conversacion = 1;
$mensaje = $_GET['mensaje'] ?? '';

if (empty($mensaje)) {
    die("No se ha proporcionado ningún mensaje.");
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

echo $texto_respuesta;
?>