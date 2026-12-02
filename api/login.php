<?php
// LOGIN: recibe correo y clave, los revisa contra la base y si estan bien abre la sesion
// POST api/login.php   { "correo": "...", "clave": "..." }

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  responder(405, ["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
}

$datos = leer_json();
$correo = trim($datos["correo"] ?? "");
$clave = $datos["clave"] ?? "";

if ($correo == "" || $clave == "") {
  responder(400, ["ok" => false, "error" => "Escribe tu correo y tu contraseña."]);
}

try {
  $consulta = $conexion->prepare("SELECT id, nombre, clave, rol FROM usuarios WHERE correo = :correo");
  $consulta->execute([":correo" => $correo]);
  $usuario = $consulta->fetch();
} catch (PDOException $e) {
  responder(500, ["ok" => false, "error" => "No se pudo revisar tu cuenta, intenta otra vez."]);
}

// password_verify compara la clave que escribio con la que esta guardada encriptada
if (!$usuario || !password_verify($clave, $usuario["clave"])) {
  responder(401, ["ok" => false, "error" => "Correo o contraseña incorrectos."]);
}

// entro bien: guardo sus datos en la sesion
$_SESSION["usuario_id"] = $usuario["id"];
$_SESSION["nombre"] = $usuario["nombre"];
$_SESSION["rol"] = $usuario["rol"];

responder(200, [
  "ok" => true,
  "usuario" => ["id" => $usuario["id"], "nombre" => $usuario["nombre"], "rol" => $usuario["rol"]]
]);
