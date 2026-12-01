<?php
// LOS USUARIOS, nomas el admin puede entrar aqui
//
// GET    api/usuarios.php          -> todos los usuarios (sin la clave) y cuantas publicaciones tienen
// PUT    api/usuarios.php?id=5     -> editar nombre, correo y rol   { "nombre": "...", "correo": "...", "rol": "admin" }
// DELETE api/usuarios.php?id=5     -> borrar la cuenta (y sus publicaciones con todo y archivos)
// (crear usuarios es con api/registro.php)

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

// el "admin" es el rol que se necesita, si no lo tienes te regresa 403
$admin = api_privada($conexion, "admin");

$metodo = $_SERVER["REQUEST_METHOD"];
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// busca un usuario por id
function buscar_usuario($conexion, $id) {
  $consulta = $conexion->prepare("SELECT id, nombre, correo, rol FROM usuarios WHERE id = :id");
  $consulta->execute([":id" => $id]);
  return $consulta->fetch() ?: null;
}

// ---------- LEER ----------
if ($metodo === "GET") {
  try {
    // el LEFT JOIN con COUNT cuenta las publicaciones de cada uno (aunque tenga 0)
    $consulta = $conexion->query(
      "SELECT u.id, u.nombre, u.correo, u.rol, DATE_FORMAT(u.fecha, '%d/%m/%Y') AS fecha, COUNT(p.id) AS publicaciones
       FROM usuarios u
       LEFT JOIN publicaciones p ON p.usuario_id = u.id
       GROUP BY u.id, u.nombre, u.correo, u.rol, u.fecha
       ORDER BY u.id"
    );
    $lista = $consulta->fetchAll();
  } catch (PDOException $e) {
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudieron leer los usuarios."]);
  }
  responder(200, ["ok" => true, "usuarios" => $lista, "yo" => $admin["id"]]);
}

// pa cambiar o borrar se necesita el token y un id que exista
if ($metodo === "PUT" || $metodo === "DELETE") {
  revisar_csrf();
  $usuario = $id > 0 ? buscar_usuario($conexion, $id) : null;
  if (!$usuario) {
    responder(404, ["ok" => false, "error" => "Ese usuario no existe."]);
  }
  $soy_yo = (int) $usuario["id"] === $admin["id"];
  // el admin no se puede borrar a si mismo, si no se quedaria sin admin la pagina
  if ($metodo === "DELETE" && $soy_yo) {
    responder(400, ["ok" => false, "error" => "No puedes borrar tu propia cuenta."]);
  }
}

// ---------- EDITAR (nombre, correo y rol) ----------
// { "nombre": "...", "correo": "...", "rol": "admin" }  -> lo que no mandes se queda como estaba
if ($metodo === "PUT") {
  $datos = leer_json();
  $nombre = trim($datos["nombre"] ?? $usuario["nombre"]);
  $correo = trim($datos["correo"] ?? $usuario["correo"]);
  $rol = $datos["rol"] ?? $usuario["rol"];

  $errores = [];
  if (!is_string($nombre) || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 40) {
    $errores[] = "El nombre debe tener entre 3 y 40 letras.";
  }
  if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
    $errores[] = "El correo no es válido.";
  }
  if (!in_array($rol, $ROLES, true)) {
    $errores[] = "El rol tiene que ser admin o usuario.";
  }
  // a si mismo se puede cambiar el nombre y el correo, pero no quitarse lo admin
  if ($soy_yo && $rol !== "admin") {
    $errores[] = "No te puedes quitar el rol de admin a ti mismo.";
  }
  if (count($errores) > 0) {
    responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
  }

  try {
    $consulta = $conexion->prepare("UPDATE usuarios SET nombre = :nombre, correo = :correo, rol = :rol WHERE id = :id");
    $consulta->execute([":nombre" => $nombre, ":correo" => $correo, ":rol" => $rol, ":id" => $id]);
  } catch (PDOException $e) {
    // 23000 = choco con el UNIQUE, ese correo ya lo tiene otra cuenta
    if ($e->getCode() === "23000") {
      responder(409, ["ok" => false, "error" => "Ese correo ya lo usa otra cuenta."]);
    }
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudo actualizar el usuario."]);
  }
  responder(200, ["ok" => true, "mensaje" => "Se actualizó la cuenta de " . $nombre . "."]);
}

// ---------- BORRAR ----------
if ($metodo === "DELETE") {
  try {
    // primero saco las rutas de sus archivos, porque el CASCADE borra las publicaciones pero no los archivos
    $consulta = $conexion->prepare("SELECT imagen, pdf FROM publicaciones WHERE usuario_id = :id");
    $consulta->execute([":id" => $id]);
    $archivos = $consulta->fetchAll();

    $consulta = $conexion->prepare("DELETE FROM usuarios WHERE id = :id");
    $consulta->execute([":id" => $id]);
  } catch (PDOException $e) {
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudo borrar el usuario."]);
  }
  foreach ($archivos as $archivo) {
    borrar_archivo($archivo["imagen"]);
    borrar_archivo($archivo["pdf"]);
  }
  responder(200, ["ok" => true, "mensaje" => "Usuario borrado."]);
}

responder(405, ["ok" => false, "error" => "Método no permitido."]);
