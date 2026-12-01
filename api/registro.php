<?php
// REGISTRO: crea una cuenta nueva (siempre con rol usuario, admin nomas lo puede dar otro admin)
// POST api/registro.php   { "nombre": "...", "correo": "...", "clave": "..." }

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  responder(405, ["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
}

$datos = leer_json();
$nombre = trim($datos["nombre"] ?? "");
$correo = trim($datos["correo"] ?? "");
$clave = $datos["clave"] ?? "";

// se valida aqui aunque el js ya valido, porque desde postman se puede mandar cualquier cosa
$errores = [];
if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40) {
  $errores[] = "El nombre debe tener entre 3 y 40 letras.";
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
  $errores[] = "El correo no es válido.";
}
// la contraseña: de 8 a 72 (password_hash no lee mas de 72) y con letras y numeros
if (!is_string($clave) || strlen($clave) < 8 || strlen($clave) > 72 || !preg_match('/[A-Za-z]/', $clave) || !preg_match('/[0-9]/', $clave)) {
  $errores[] = "La contraseña debe tener de 8 a 72 caracteres, con letras y números.";
}
if (count($errores) > 0) {
  responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
}

try {
  $consulta = $conexion->prepare("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, 'usuario')");
  $consulta->execute([
    ":nombre" => $nombre,
    ":correo" => $correo,
    // password_hash revuelve la clave con bcrypt, ni yo puedo saber cual era
    ":clave" => password_hash($clave, PASSWORD_DEFAULT)
  ]);
  $id = (int) $conexion->lastInsertId();
} catch (PDOException $e) {
  // el 23000 es el error de mysql cuando choca con un UNIQUE (el correo ya existe)
  if ($e->getCode() === "23000") {
    responder(409, ["ok" => false, "error" => "Ya hay una cuenta con ese correo."]);
  }
  error_log($e->getMessage());
  responder(500, ["ok" => false, "error" => "No se pudo crear la cuenta."]);
}

// lo dejo con la sesion abierta de una vez
iniciar_sesion(["id" => $id]);

responder(201, [
  "ok" => true,
  "usuario" => ["id" => $id, "nombre" => $nombre, "rol" => "usuario"],
  "csrf" => $_SESSION["csrf"]
]);
