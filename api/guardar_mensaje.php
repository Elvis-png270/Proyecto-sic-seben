<?php
// este php recibe un mensaje del formulario de contacto y lo guarda en la base
// el js le manda los datos en formato json y este le contesta tambien en json

// le aviso al navegador que lo que le voy a regresar es json
header("Content-Type: application/json; charset=utf-8");

// las funciones de siempre (que no salgan pantallazos de error si algo truena)
define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();

// nomas acepto POST, que es como se mandan datos pa guardar
// el 405 es el codigo de "metodo no permitido"
if ($_SERVER["REQUEST_METHOD"] != "POST") {
  http_response_code(405);
  echo json_encode(["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
  exit;
}

// file_get_contents("php://input") lee lo que mando el js, y json_decode lo convierte en arreglo de php
// el true es pa que sea un arreglo y no un objeto
$datos = json_decode(file_get_contents("php://input"), true);
if (!is_array($datos)) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => "No llegaron datos."]);
  exit;
}

// saco cada dato, el ?? "" es pa que si no viene use un texto vacio, y el trim le quita los espacios de las orillas
$nombre = trim($datos["nombre"] ?? "");
$correo = trim($datos["correo"] ?? "");
$personaje = trim($datos["personaje"] ?? "");
$seccion = trim($datos["seccion"] ?? "");
$terminado = trim($datos["terminado"] ?? "");
$mensaje = trim($datos["mensaje"] ?? "");

// OJO: aunque el js ya valida, aqui se vuelve a validar
// porque alguien podria mandar datos directo al php sin pasar por el formulario
// mb_strlen cuenta las letras bien aunque tengan acento
$errores = [];
if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40) {
  $errores[] = "El nombre debe tener entre 3 y 40 letras.";
}
// filter_var con FILTER_VALIDATE_EMAIL revisa que tenga forma de correo
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
  $errores[] = "El correo no es válido.";
}
// in_array revisa que el valor sea uno de la lista, asi nadie mete otra cosa
if (!in_array($personaje, ["Michael", "Franklin", "Trevor", "Lester", "Lamar", "Chop"])) {
  $errores[] = "Escoge un personaje de la lista.";
}
if (!in_array($seccion, ["Personajes", "Soundtrack", "Historia", "GTA VI", "Quiz"])) {
  $errores[] = "Escoge una sección de la lista.";
}
if (!in_array($terminado, ["Sí", "No"])) {
  $errores[] = "Dinos si ya terminaste el juego.";
}
if (mb_strlen($mensaje) < 10 || mb_strlen($mensaje) > 300) {
  $errores[] = "El mensaje debe tener entre 10 y 300 letras.";
}

// si hubo algun error no guardo nada, el 400 es el codigo de "datos mal mandados"
if (count($errores) > 0) {
  http_response_code(400);
  echo json_encode(["ok" => false, "error" => implode(" ", $errores)]);
  exit;
}

// hasta aqui ya se que los datos estan bien, ahora si me conecto
require __DIR__ . "/../config/conexion.php";

// el INSERT guarda un registro nuevo
// los :nombre, :correo... son lugares vacios que se llenan despues con execute
// esto se llama consulta preparada y evita la inyeccion sql (que alguien meta codigo sql en el formulario)
$sql = "INSERT INTO mensajes (nombre, correo, personaje, seccion, terminado, mensaje)
        VALUES (:nombre, :correo, :personaje, :seccion, :terminado, :mensaje)";

try {
  $consulta = $conexion->prepare($sql);
  $consulta->execute([
    ":nombre" => $nombre,
    ":correo" => $correo,
    ":personaje" => $personaje,
    ":seccion" => $seccion,
    ":terminado" => $terminado,
    ":mensaje" => $mensaje
  ]);
  // el 201 es el codigo de "se creo algo nuevo", y lastInsertId da el id que le toco
  http_response_code(201);
  echo json_encode(["ok" => true, "id" => (int) $conexion->lastInsertId()]);
} catch (PDOException $e) {
  http_response_code(500);
  echo json_encode(["ok" => false, "error" => "No se pudo guardar el mensaje."]);
}
