<?php
// EL CRUD DE LAS PUBLICACIONES (crear, leer, editar y borrar)
//
// GET    api/publicaciones.php            -> todas (cualquiera las puede ver)
// GET    api/publicaciones.php?mias=1     -> nomas las mias (con sesion)
// GET    api/publicaciones.php?id=5       -> una sola
// POST   api/publicaciones.php            -> crear (form-data con imagen y pdf, con sesion)
// POST   api/publicaciones.php?id=5       -> editar (dueño o admin)
// DELETE api/publicaciones.php?id=5       -> borrar (dueño o admin)
//
// pa editar uso POST (y no PUT) porque php nomas sabe leer archivos que lleguen por POST

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

$metodo = $_SERVER["REQUEST_METHOD"];
// si viene un id en la url lo convierto a numero, si no es 0
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// la consulta pa leer, con el JOIN saco tambien el nombre del que la escribio
$SELECT = "SELECT p.id, p.usuario_id, p.titulo, p.personaje, p.contenido, p.imagen, p.pdf,
                  DATE_FORMAT(p.fecha, '%d/%m/%Y') AS fecha, u.nombre AS autor
           FROM publicaciones p
           JOIN usuarios u ON u.id = p.usuario_id";

// busca una publicacion por id, regresa false si no existe
function buscar_publicacion($conexion, $id) {
  global $SELECT;
  $consulta = $conexion->prepare("$SELECT WHERE p.id = :id");
  $consulta->execute([":id" => $id]);
  return $consulta->fetch();
}

// el dueño de la publicacion o un admin la pueden editar o borrar, los demas no
function puede_editar($usuario, $publicacion) {
  if (!$usuario) {
    return false;
  }
  return $usuario["rol"] == "admin" || $usuario["id"] == $publicacion["usuario_id"];
}

// revisa los campos del formulario y regresa la lista de errores
function validar_publicacion($titulo, $personaje, $contenido) {
  global $PERSONAJES;
  $errores = [];
  if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 100) {
    $errores[] = "El título debe tener entre 5 y 100 letras.";
  }
  if (!in_array($personaje, $PERSONAJES)) {
    $errores[] = "Escoge un personaje de la lista.";
  }
  // pa contar las letras le quito las etiquetas, si no un <p></p> vacio contaria como texto
  if (mb_strlen(trim(strip_tags($contenido))) < 20) {
    $errores[] = "El contenido debe tener al menos 20 letras.";
  }
  // reviso los archivos (si mandaron)
  $error = revisar_archivo("imagen", "imagen");
  if ($error != "") {
    $errores[] = $error;
  }
  $error = revisar_archivo("pdf", "pdf");
  if ($error != "") {
    $errores[] = $error;
  }
  return $errores;
}

$usuario = usuario_actual();

// ---------- LEER (READ) ----------
if ($metodo == "GET") {
  try {
    // una sola
    if ($id > 0) {
      $publicacion = buscar_publicacion($conexion, $id);
      if (!$publicacion) {
        responder(404, ["ok" => false, "error" => "Esa publicación no existe."]);
      }
      $publicacion["puede_editar"] = puede_editar($usuario, $publicacion);
      responder(200, ["ok" => true, "publicacion" => $publicacion]);
    }

    // las mias o todas
    if (isset($_GET["mias"])) {
      api_privada();
      $consulta = $conexion->prepare("$SELECT WHERE p.usuario_id = :id ORDER BY p.id DESC");
      $consulta->execute([":id" => $usuario["id"]]);
    } else {
      $consulta = $conexion->query("$SELECT ORDER BY p.id DESC");
    }
    $lista = $consulta->fetchAll();
  } catch (PDOException $e) {
    responder(500, ["ok" => false, "error" => "No se pudieron leer las publicaciones."]);
  }

  // a cada una le digo si el que pregunta la puede editar (pa enseñar o no los botones)
  foreach ($lista as $i => $publicacion) {
    $lista[$i]["puede_editar"] = puede_editar($usuario, $publicacion);
  }
  responder(200, ["ok" => true, "publicaciones" => $lista]);
}

// ---------- CREAR (CREATE) ----------
if ($metodo == "POST" && $id == 0) {
  api_privada();

  $titulo = trim($_POST["titulo"] ?? "");
  $personaje = trim($_POST["personaje"] ?? "");
  $contenido = limpiar_html($_POST["contenido"] ?? "");

  $errores = validar_publicacion($titulo, $personaje, $contenido);
  // al crear la imagen es obligatoria, el pdf no
  if (!isset($_FILES["imagen"]) || $_FILES["imagen"]["error"] == UPLOAD_ERR_NO_FILE) {
    $errores[] = "Sube una imagen.";
  }
  if (count($errores) > 0) {
    responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
  }

  try {
    // primero guardo los archivos en la carpeta y luego su ruta en la base
    $imagen = guardar_archivo("imagen", "imagenes");
    $pdf = guardar_archivo("pdf", "pdfs");

    $consulta = $conexion->prepare(
      "INSERT INTO publicaciones (usuario_id, titulo, personaje, contenido, imagen, pdf)
       VALUES (:usuario, :titulo, :personaje, :contenido, :imagen, :pdf)"
    );
    $consulta->execute([
      ":usuario" => $usuario["id"],
      ":titulo" => $titulo,
      ":personaje" => $personaje,
      ":contenido" => $contenido,
      ":imagen" => $imagen,
      ":pdf" => $pdf
    ]);
  } catch (PDOException $e) {
    responder(500, ["ok" => false, "error" => "No se pudo guardar la publicación."]);
  }

  responder(201, ["ok" => true, "id" => (int) $conexion->lastInsertId(), "mensaje" => "Publicación creada."]);
}

// ---------- EDITAR (UPDATE) ----------
if ($metodo == "POST" && $id > 0) {
  api_privada();

  $publicacion = buscar_publicacion($conexion, $id);
  if (!$publicacion) {
    responder(404, ["ok" => false, "error" => "Esa publicación no existe."]);
  }
  if (!puede_editar($usuario, $publicacion)) {
    responder(403, ["ok" => false, "error" => "Solo puedes editar tus propias publicaciones."]);
  }

  $titulo = trim($_POST["titulo"] ?? "");
  $personaje = trim($_POST["personaje"] ?? "");
  $contenido = limpiar_html($_POST["contenido"] ?? "");

  // al editar los archivos son opcionales, si no mandan uno nuevo se queda el que estaba
  $errores = validar_publicacion($titulo, $personaje, $contenido);
  if (count($errores) > 0) {
    responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
  }

  $imagen = $publicacion["imagen"];
  $pdf = $publicacion["pdf"];

  // si subieron imagen nueva borro la vieja
  $imagen_nueva = guardar_archivo("imagen", "imagenes");
  if ($imagen_nueva) {
    borrar_archivo($imagen);
    $imagen = $imagen_nueva;
  }
  // lo mismo con el pdf
  $pdf_nuevo = guardar_archivo("pdf", "pdfs");
  if ($pdf_nuevo) {
    borrar_archivo($pdf);
    $pdf = $pdf_nuevo;
  } else if (($_POST["quitar_pdf"] ?? "") == "1") {
    // si marcaron "quitar pdf" y no subieron otro, el pdf se queda vacio
    borrar_archivo($pdf);
    $pdf = null;
  }

  try {
    $consulta = $conexion->prepare(
      "UPDATE publicaciones
       SET titulo = :titulo, personaje = :personaje, contenido = :contenido, imagen = :imagen, pdf = :pdf
       WHERE id = :id"
    );
    $consulta->execute([
      ":titulo" => $titulo,
      ":personaje" => $personaje,
      ":contenido" => $contenido,
      ":imagen" => $imagen,
      ":pdf" => $pdf,
      ":id" => $id
    ]);
  } catch (PDOException $e) {
    responder(500, ["ok" => false, "error" => "No se pudo editar la publicación."]);
  }

  responder(200, ["ok" => true, "mensaje" => "Publicación actualizada."]);
}

// ---------- BORRAR (DELETE) ----------
if ($metodo == "DELETE") {
  api_privada();

  $publicacion = buscar_publicacion($conexion, $id);
  if (!$publicacion) {
    responder(404, ["ok" => false, "error" => "Esa publicación no existe."]);
  }
  if (!puede_editar($usuario, $publicacion)) {
    responder(403, ["ok" => false, "error" => "Solo puedes borrar tus propias publicaciones."]);
  }

  try {
    $consulta = $conexion->prepare("DELETE FROM publicaciones WHERE id = :id");
    $consulta->execute([":id" => $id]);
  } catch (PDOException $e) {
    responder(500, ["ok" => false, "error" => "No se pudo borrar la publicación."]);
  }

  // y sus archivos tambien
  borrar_archivo($publicacion["imagen"]);
  borrar_archivo($publicacion["pdf"]);

  responder(200, ["ok" => true, "mensaje" => "Publicación borrada."]);
}

// cualquier otro metodo (PUT, PATCH, etc) no se vale
responder(405, ["ok" => false, "error" => "Método no permitido."]);
