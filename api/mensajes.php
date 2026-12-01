<?php
// LOS MENSAJES DE CONTACTO
//
// GET    api/mensajes.php           -> los ultimos 20 pa la pagina de contacto (sin el correo, cualquiera los ve)
// GET    api/mensajes.php?todos=1   -> todos con correo (nomas admin, pa la bandeja del panel)
// DELETE api/mensajes.php?id=5      -> borrar uno (nomas admin)
// (crear es con api/guardar_mensaje.php, el del formulario)

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

$metodo = $_SERVER["REQUEST_METHOD"];

if ($metodo === "GET") {
  try {
    if (isset($_GET["todos"])) {
      api_privada($conexion, "admin");
      $consulta = $conexion->query(
        "SELECT id, nombre, correo, personaje, seccion, terminado, mensaje, DATE_FORMAT(fecha, '%d/%m/%Y %H:%i') AS fecha
         FROM mensajes ORDER BY id DESC"
      );
    } else {
      // OJO: aqui no saco el correo, porque esta lista la puede ver cualquiera
      $consulta = $conexion->query(
        "SELECT nombre, personaje, seccion, terminado, mensaje, DATE_FORMAT(fecha, '%d/%m/%Y') AS fecha
         FROM mensajes ORDER BY id DESC LIMIT 20"
      );
    }
    $mensajes = $consulta->fetchAll();
  } catch (PDOException $e) {
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudieron leer los mensajes."]);
  }
  responder(200, ["ok" => true, "mensajes" => $mensajes]);
}

if ($metodo === "DELETE") {
  api_privada($conexion, "admin");
  revisar_csrf();
  $id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;
  try {
    $consulta = $conexion->prepare("DELETE FROM mensajes WHERE id = :id");
    $consulta->execute([":id" => $id]);
  } catch (PDOException $e) {
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudo borrar el mensaje."]);
  }
  // rowCount dice cuantos se borraron, si es 0 es que no existia
  if ($consulta->rowCount() === 0) {
    responder(404, ["ok" => false, "error" => "Ese mensaje no existe."]);
  }
  responder(200, ["ok" => true, "mensaje" => "Mensaje borrado."]);
}

responder(405, ["ok" => false, "error" => "Método no permitido."]);
