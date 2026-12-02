<?php
// cosas que usan varios php, asi no las repito en cada archivo

// las listas de opciones que si se valen, las uso pa validar lo que llega
$PERSONAJES = ["Michael", "Franklin", "Trevor", "Lester", "Lamar", "Chop"];
$ROLES = ["admin", "usuario"];

// contesta en json con su codigo http (200 bien, 201 creado, 400 datos mal, 401 sin sesion, 403 sin permiso, 404 no existe...)
// y el exit corta todo pa que no se siga ejecutando nada despues
function responder($codigo, $datos) {
  http_response_code($codigo);
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode($datos, JSON_UNESCAPED_UNICODE);
  exit;
}

// lee el json que manda el js y lo regresa como arreglo
function leer_json() {
  $datos = json_decode(file_get_contents("php://input"), true);
  if (!is_array($datos)) {
    responder(400, ["ok" => false, "error" => "No llegaron datos (manda un JSON)."]);
  }
  return $datos;
}

// ---------- texto enriquecido ----------
// el editor (summernote) manda html con negritas, listas, links...
// strip_tags le quita todas las etiquetas MENOS las que pongo en la lista
// asi nadie puede meter un <script> con codigo malo
function limpiar_html($html) {
  $html = strip_tags($html, "<p><br><b><strong><i><em><u><ul><ol><li><h3><h4><blockquote><a>");
  // y les quito los onclick, onmouseover... y los links con javascript: que tambien pueden meter codigo
  $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
  $html = str_ireplace("javascript:", "", $html);
  return trim($html);
}

// ---------- subida de archivos ----------
// revisa el archivo que llego en $_FILES[$campo]
// regresa "" si esta bien (o si no mandaron nada) o el texto del error
function revisar_archivo($campo, $tipo) {
  // si no mandaron archivo no hay error (el que lo pide obligatorio lo revisa aparte)
  if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] == UPLOAD_ERR_NO_FILE) {
    return "";
  }
  $archivo = $_FILES[$campo];
  if ($archivo["error"] != UPLOAD_ERR_OK) {
    return "No se pudo subir el archivo de $tipo.";
  }

  // saco la extension del nombre (jpg, png, pdf...) en minusculas
  $extension = strtolower(pathinfo($archivo["name"], PATHINFO_EXTENSION));

  if ($tipo == "imagen") {
    if (!in_array($extension, ["jpg", "jpeg", "png", "webp"])) {
      return "La imagen tiene que ser JPG, PNG o WEBP.";
    }
    if ($archivo["size"] > 2 * 1024 * 1024) {
      return "La imagen no puede pesar más de 2 MB.";
    }
  } else {
    if ($extension != "pdf") {
      return "El documento tiene que ser un PDF.";
    }
    if ($archivo["size"] > 5 * 1024 * 1024) {
      return "El PDF no puede pesar más de 5 MB.";
    }
  }
  return "";
}

// guarda el archivo (ya revisado) en su carpeta y regresa la ruta pa guardarla en la base
// regresa null si no mandaron archivo
function guardar_archivo($campo, $carpeta) {
  if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] == UPLOAD_ERR_NO_FILE) {
    return null;
  }
  $extension = strtolower(pathinfo($_FILES[$campo]["name"], PATHINFO_EXTENSION));
  // le pongo de nombre la hora + un numero al azar pa que no se encimen dos archivos con el mismo nombre
  $nombre = time() . "_" . rand(1000, 9999) . "." . $extension;
  $ruta = "subidas/$carpeta/$nombre";
  // move_uploaded_file pasa el archivo de la carpeta temporal a mi carpeta
  move_uploaded_file($_FILES[$campo]["tmp_name"], __DIR__ . "/../" . $ruta);
  return $ruta;
}

// borra un archivo de la carpeta subidas (cuando se borra o se cambia una publicacion)
function borrar_archivo($ruta) {
  if ($ruta && file_exists(__DIR__ . "/../" . $ruta)) {
    unlink(__DIR__ . "/../" . $ruta);
  }
}

// pa imprimir texto en el html sin que se cuele codigo (convierte < > " en texto normal)
function e($texto) {
  return htmlspecialchars($texto, ENT_QUOTES, "UTF-8");
}
