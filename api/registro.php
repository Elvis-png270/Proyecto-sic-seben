<?php
// REGISTRO: crea una cuenta nueva (siempre con rol usuario, admin nomas lo puede dar otro admin)
// POST api/registro.php   { "nombre": "...", "correo": "...", "clave": "..." }

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  responder(405, ["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
}

$datos = leer_json();
$nombre = trim($datos["nombre"] ?? "");
$correo = trim($datos["correo"] ?? "");
$clave = $datos["clave"] ?? "";

// se valida aqui aunque el js ya valido, porque alguien puede mandar datos directo al php cualquier cosa
$errores = [];
if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40) {
  $errores[] = "El nombre debe tener entre 3 y 40 letras.";
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
  $errores[] = "El correo no es válido.";
}
if (strlen($clave) < 8) {
  $errores[] = "La contraseña debe tener al menos 8 caracteres.";
}
if (count($errores) > 0) {
  responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
}

try {
  $consulta = $conexion->prepare("INSERT INTO usuarios (nombre, correo, clave, rol) VALUES (:nombre, :correo, :clave, 'usuario')");
  $consulta->execute([
    ":nombre" => $nombre,
    ":correo" => $correo,
    // password_hash encripta la clave, en la base nunca se guarda la clave de verdad
    ":clave" => password_hash($clave, PASSWORD_DEFAULT)
  ]);
  $id = (int) $conexion->lastInsertId();
} catch (PDOException $e) {
  // el 23000 es el error de mysql cuando el correo ya existe (es UNIQUE)
  if ($e->getCode() == "23000") {
    responder(409, ["ok" => false, "error" => "Ya hay una cuenta con ese correo."]);
  }
  responder(500, ["ok" => false, "error" => "No se pudo crear la cuenta."]);
}

// lo dejo con la sesion abierta de una vez
$_SESSION["usuario_id"] = $id;
$_SESSION["nombre"] = $nombre;
$_SESSION["rol"] = "usuario";

responder(201, ["ok" => true, "usuario" => ["id" => $id, "nombre" => $nombre, "rol" => "usuario"]]);
