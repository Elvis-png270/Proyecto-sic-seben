<?php
// EL CRUD DE LAS PUBLICACIONES (crear, leer, editar y borrar)
//
// GET    api/publicaciones.php            -> todas (cualquiera las puede ver)
// GET    api/publicaciones.php?mias=1     -> nomas las mias (con sesion)
// GET    api/publicaciones.php?id=5       -> una sola
// POST   api/publicaciones.php            -> crear (form-data con imagen y pdf, con sesion)
// POST   api/publicaciones.php?id=5  + _metodo=PUT  -> editar (dueño o admin)
// DELETE api/publicaciones.php?id=5       -> borrar (dueño o admin)
//
// pa editar uso POST con _metodo=PUT porque php no lee archivos que vengan por PUT de verdad

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

$metodo = $_SERVER["REQUEST_METHOD"];
if ($metodo === "POST" && ($_POST["_metodo"] ?? "") === "PUT") {
  $metodo = "PUT";
}
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// si mandan archivos mas pesados que el limite de php, php tira todo y $_POST llega vacio
if ($metodo === "POST" && empty($_POST) && empty($_FILES) && (int) ($_SERVER["CONTENT_LENGTH"] ?? 0) > 0) {
  responder(413, ["ok" => false, "error" => "Los archivos pesan demasiado."]);
}

// la consulta base pa leer, con el JOIN saco tambien el nombre del que la escribio
$SELECT = "SELECT p.id, p.usuario_id, p.titulo, p.personaje, p.contenido, p.imagen, p.pdf,
                  DATE_FORMAT(p.fecha, '%d/%m/%Y') AS fecha, u.nombre AS autor
           FROM publicaciones p
           JOIN usuarios u ON u.id = p.usuario_id";

// busca una publicacion por id, regresa null si no existe
function buscar_publicacion($conexion, $id) {
  global $SELECT;
  $consulta = $conexion->prepare("$SELECT WHERE p.id = :id");
  $consulta->execute([":id" => $id]);
  $fila = $consulta->fetch();
  return $fila ?: null;
}

// el dueño de la publicacion o un admin la pueden editar o borrar, los demas no
function puede_editar($usuario, $publicacion) {
  return $usuario && ($usuario["rol"] === "admin" || $usuario["id"] === (int) $publicacion["usuario_id"]);
}

// revisa los campos de texto del formulario, regresa los datos limpios y la lista de errores
function validar_publicacion() {
  global $PERSONAJES;
  $titulo = trim($_POST["titulo"] ?? "");
  $personaje = trim($_POST["personaje"] ?? "");
  $contenido = limpiar_html($_POST["contenido"] ?? "");
  // pa contar las letras le quito las etiquetas, si no un <p></p> vacio contaria como texto
  $letras = mb_strlen(trim(html_entity_decode(strip_tags($contenido), ENT_QUOTES, "UTF-8")));

  $errores = [];
  if (mb_strlen($titulo) < 5 || mb_strlen($titulo) > 100) {
    $errores[] = "El título debe tener entre 5 y 100 letras.";
  }
  if (!in_array($personaje, $PERSONAJES, true)) {
    $errores[] = "Escoge un personaje de la lista.";
  }
  if ($letras < 20 || $letras > 5000 || strlen($contenido) > 60000) {
    $errores[] = "El contenido debe tener entre 20 y 5000 letras.";
  }
  return [["titulo" => $titulo, "personaje" => $personaje, "contenido" => $contenido], $errores];
}

// ---------- LEER (READ) ----------
if ($metodo === "GET") {
  $usuario = usuario_actual($conexion);

  try {
    if ($id > 0) {
      $publicacion = buscar_publicacion($conexion, $id);
      if (!$publicacion) {
        responder(404, ["ok" => false, "error" => "Esa publicación no existe."]);
      }
      $publicacion["puede_editar"] = puede_editar($usuario, $publicacion);
      responder(200, ["ok" => true, "publicacion" => $publicacion]);
    }

    if (isset($_GET["mias"])) {
      if (!$usuario) {
        responder(401, ["ok" => false, "error" => "Tienes que iniciar sesión."]);
      }
      $consulta = $conexion->prepare("$SELECT WHERE p.usuario_id = :id ORDER BY p.id DESC");
      $consulta->execute([":id" => $usuario["id"]]);
    } else {
      $consulta = $conexion->query("$SELECT ORDER BY p.id DESC");
    }
    $lista = $consulta->fetchAll();
  } catch (PDOException $e) {
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudieron leer las publicaciones."]);
  }

  // a cada una le digo si el que pregunta la puede editar (pa enseñar o no los botones)
  foreach ($lista as $i => $publicacion) {
    $lista[$i]["puede_editar"] = puede_editar($usuario, $publicacion);
  }
  responder(200, ["ok" => true, "publicaciones" => $lista]);
}

// ---------- CREAR (CREATE) ----------
if ($metodo === "POST") {
  $usuario = api_privada($conexion);
  revisar_csrf();

  [$datos, $errores] = validar_publicacion();

  // la imagen es obligatoria al crear, el pdf no
  if (!isset($_FILES["imagen"]) || $_FILES["imagen"]["error"] === UPLOAD_ERR_NO_FILE) {
    $errores[] = "Sube una imagen.";
  } else {
    $error = revisar_archivo("imagen", "imagen");
    if ($error) {
      $errores[] = $error;
    }
  }
  $error = revisar_archivo("pdf", "pdf");
  if ($error) {
    $errores[] = $error;
  }

  if (count($errores) > 0) {
    responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
  }

  // hasta aqui todo esta bien, ahora si guardo los archivos y luego el registro
  $imagen = null;
  $pdf = null;
  try {
    $imagen = mover_archivo("imagen", "imagen");
    $pdf = mover_archivo("pdf", "pdf");

    $consulta = $conexion->prepare(
      "INSERT INTO publicaciones (usuario_id, titulo, personaje, contenido, imagen, pdf)
       VALUES (:usuario, :titulo, :personaje, :contenido, :imagen, :pdf)"
    );
    $consulta->execute([
      ":usuario" => $usuario["id"],
      ":titulo" => $datos["titulo"],
      ":personaje" => $datos["personaje"],
      ":contenido" => $datos["contenido"],
      ":imagen" => $imagen,
      ":pdf" => $pdf
    ]);
  } catch (Throwable $e) {
    // si fallo la base, borro los archivos que ya habia guardado pa que no se queden de basura
    error_log($e->getMessage());
    borrar_archivo($imagen);
    borrar_archivo($pdf);
    responder(500, ["ok" => false, "error" => "No se pudo guardar la publicación."]);
  }

  responder(201, ["ok" => true, "id" => (int) $conexion->lastInsertId(), "mensaje" => "Publicación creada."]);
}

// ---------- EDITAR (UPDATE) ----------
if ($metodo === "PUT") {
  $usuario = api_privada($conexion);
  revisar_csrf();

  $publicacion = $id > 0 ? buscar_publicacion($conexion, $id) : null;
  if (!$publicacion) {
    responder(404, ["ok" => false, "error" => "Esa publicación no existe."]);
  }
  if (!puede_editar($usuario, $publicacion)) {
    responder(403, ["ok" => false, "error" => "Solo puedes editar tus propias publicaciones."]);
  }

  [$datos, $errores] = validar_publicacion();
  // al editar los archivos son opcionales, si no mandan uno nuevo se queda el que estaba
  foreach (["imagen", "pdf"] as $campo) {
    $error = revisar_archivo($campo, $campo);
    if ($error) {
      $errores[] = $error;
    }
  }
  if (count($errores) > 0) {
    responder(400, ["ok" => false, "error" => implode(" ", $errores)]);
  }

  $imagen_nueva = null;
  $pdf_nuevo = null;
  try {
    $imagen_nueva = mover_archivo("imagen", "imagen");
    $pdf_nuevo = mover_archivo("pdf", "pdf");
    // si marcaron "quitar pdf" y no subieron otro, el pdf se queda vacio
    $quitar_pdf = ($_POST["quitar_pdf"] ?? "") === "1" && !$pdf_nuevo;

    $consulta = $conexion->prepare(
      "UPDATE publicaciones
       SET titulo = :titulo, personaje = :personaje, contenido = :contenido, imagen = :imagen, pdf = :pdf
       WHERE id = :id"
    );
    $consulta->execute([
      ":titulo" => $datos["titulo"],
      ":personaje" => $datos["personaje"],
      ":contenido" => $datos["contenido"],
      ":imagen" => $imagen_nueva ?? $publicacion["imagen"],
      ":pdf" => $quitar_pdf ? null : ($pdf_nuevo ?? $publicacion["pdf"]),
      ":id" => $id
    ]);
  } catch (Throwable $e) {
    error_log($e->getMessage());
    borrar_archivo($imagen_nueva);
    borrar_archivo($pdf_nuevo);
    responder(500, ["ok" => false, "error" => "No se pudo editar la publicación."]);
  }

  // ya que se guardo, borro los archivos viejos que se cambiaron
  if ($imagen_nueva) {
    borrar_archivo($publicacion["imagen"]);
  }
  if ($pdf_nuevo || $quitar_pdf) {
    borrar_archivo($publicacion["pdf"]);
  }

  responder(200, ["ok" => true, "mensaje" => "Publicación actualizada."]);
}

// ---------- BORRAR (DELETE) ----------
if ($metodo === "DELETE") {
  $usuario = api_privada($conexion);
  revisar_csrf();

  $publicacion = $id > 0 ? buscar_publicacion($conexion, $id) : null;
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
    error_log($e->getMessage());
    responder(500, ["ok" => false, "error" => "No se pudo borrar la publicación."]);
  }

  // y sus archivos tambien
  borrar_archivo($publicacion["imagen"]);
  borrar_archivo($publicacion["pdf"]);

  responder(200, ["ok" => true, "mensaje" => "Publicación borrada."]);
}

// cualquier otro metodo (PATCH, etc) no se vale
responder(405, ["ok" => false, "error" => "Método no permitido."]);
