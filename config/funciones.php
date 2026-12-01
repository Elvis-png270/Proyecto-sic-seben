<?php
// cosas que usan varios php, asi no las repito en cada archivo

// que php NO le enseñe los errores al usuario en la pantalla (se ven feos y le dan pistas a los hackers)
// los errores se siguen guardando en el log de apache (C:\xampp\apache\logs\error.log) pa que yo los pueda ver
ini_set("display_errors", "0");
ini_set("log_errors", "1");
error_reporting(E_ALL);

// las listas de opciones que si se valen, las uso pa validar lo que llega
$PERSONAJES = ["Michael", "Franklin", "Trevor", "Lester", "Lamar", "Chop"];
$ROLES = ["admin", "usuario"];

// los tipos de archivo que se pueden subir: carpeta donde se guardan, peso maximo y los tipos que se aceptan
// la llave es el tipo de verdad del archivo (mime) y el valor la extension que le pongo yo
$ARCHIVOS = [
  "imagen" => [
    "carpeta" => "subidas/imagenes",
    "maximo" => 2 * 1024 * 1024, // 2 MB
    "tipos" => ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"]
  ],
  "pdf" => [
    "carpeta" => "subidas/pdfs",
    "maximo" => 5 * 1024 * 1024, // 5 MB
    "tipos" => ["application/pdf" => "pdf"]
  ]
];

// contesta en json con su codigo http (200 bien, 201 creado, 400 datos mal, 401 sin sesion, 403 sin permiso, 404 no existe...)
// y el exit corta todo pa que no se siga ejecutando nada despues
function responder($codigo, $datos) {
  http_response_code($codigo);
  header("Content-Type: application/json; charset=utf-8");
  echo json_encode($datos, JSON_UNESCAPED_UNICODE);
  exit;
}

// lee el json que manda el js o postman y lo regresa como arreglo
function leer_json() {
  $datos = json_decode(file_get_contents("php://input"), true);
  if (!is_array($datos)) {
    responder(400, ["ok" => false, "error" => "No llegaron datos (manda un JSON)."]);
  }
  return $datos;
}

// si algo truena y ningun try-catch lo cacho, en vez de la pantalla de error fatal contesto un json normalito
function api_sin_pantallazos() {
  set_exception_handler(function ($error) {
    error_log($error);
    responder(500, ["ok" => false, "error" => "Algo falló en el servidor, intenta otra vez."]);
  });
}

// ---------- texto enriquecido ----------
// el editor (summernote) manda html con negritas, listas, links...
// pero alguien podria mandar un <script> o un onclick pa meter codigo malo (eso se llama xss)
// entonces aqui nomas dejo pasar las etiquetas de esta lista y les quito los atributos raros
function limpiar_html($html) {
  $permitidas = ["p", "br", "b", "strong", "i", "em", "u", "ul", "ol", "li", "h3", "h4", "blockquote", "a"];

  // DOMDocument lee el html como arbolito pa poder revisar etiqueta por etiqueta
  // lo del xml encoding utf-8 es pa que no se rompan los acentos, y el div es pa tener todo dentro de uno solo
  $documento = new DOMDocument();
  libxml_use_internal_errors(true); // que no se queje si el html viene medio mal hecho
  $documento->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
  libxml_clear_errors();

  $caja = $documento->getElementsByTagName("div")->item(0);
  if (!$caja) {
    return "";
  }
  limpiar_nodo($caja, $permitidas);

  // junto otra vez lo que quedo adentro del div en un texto
  $limpio = "";
  foreach ($caja->childNodes as $hijo) {
    $limpio .= $documento->saveHTML($hijo);
  }
  return trim($limpio);
}

function limpiar_nodo($nodo, $permitidas) {
  // iterator_to_array copia la lista de hijos, porque si borro mientras la recorro se brinca algunos
  foreach (iterator_to_array($nodo->childNodes) as $hijo) {
    if ($hijo->nodeType === XML_TEXT_NODE) {
      continue; // el texto normal se queda
    }
    if ($hijo->nodeType !== XML_ELEMENT_NODE) {
      $nodo->removeChild($hijo); // comentarios y cosas raras fuera
      continue;
    }

    $etiqueta = strtolower($hijo->nodeName);

    // estas se borran con todo y lo que traen adentro
    if (in_array($etiqueta, ["script", "style", "iframe", "object", "embed", "form", "input", "img", "svg", "video", "audio"])) {
      $nodo->removeChild($hijo);
      continue;
    }

    // primero limpio lo que trae adentro
    limpiar_nodo($hijo, $permitidas);

    // si la etiqueta no esta en la lista la quito pero dejo su texto (saco a sus hijos y luego la borro)
    if (!in_array($etiqueta, $permitidas)) {
      while ($hijo->firstChild) {
        $nodo->insertBefore($hijo->firstChild, $hijo);
      }
      $nodo->removeChild($hijo);
      continue;
    }

    // le quito TODOS los atributos (style, onclick, class...), menos el href de los links
    foreach (iterator_to_array($hijo->attributes) as $atributo) {
      if (!($etiqueta === "a" && $atributo->name === "href")) {
        $hijo->removeAttribute($atributo->name);
      }
    }

    // los links nomas pueden ir a paginas http/https o a un correo, nada de javascript:
    if ($etiqueta === "a") {
      $destino = trim($hijo->getAttribute("href"));
      if (preg_match('#^(https?://|mailto:)#i', $destino)) {
        $hijo->setAttribute("target", "_blank");
        $hijo->setAttribute("rel", "noopener noreferrer");
      } else {
        $hijo->removeAttribute("href");
      }
    }
  }
}

// ---------- subida de archivos ----------
// revisa el archivo que llego en $_FILES[$campo] SIN guardarlo todavia
// regresa "" si esta bien (o si no mandaron nada) o el texto del error
function revisar_archivo($campo, $tipo) {
  global $ARCHIVOS;
  $reglas = $ARCHIVOS[$tipo];

  if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] === UPLOAD_ERR_NO_FILE) {
    return "";
  }
  $archivo = $_FILES[$campo];

  if ($archivo["error"] === UPLOAD_ERR_INI_SIZE || $archivo["error"] === UPLOAD_ERR_FORM_SIZE) {
    return "El archivo de $tipo pesa demasiado.";
  }
  if ($archivo["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo["tmp_name"])) {
    return "No se pudo subir el archivo de $tipo, intenta otra vez.";
  }
  if ($archivo["size"] > $reglas["maximo"]) {
    return "El archivo de $tipo no puede pesar más de " . ($reglas["maximo"] / 1024 / 1024) . " MB.";
  }

  // OJO: no me fio del nombre ni de la extension (alguien puede renombrar un virus.php a foto.jpg)
  // finfo lee los primeros bytes del archivo pa saber que es de verdad
  $tipo_real = (new finfo(FILEINFO_MIME_TYPE))->file($archivo["tmp_name"]);
  if (!isset($reglas["tipos"][$tipo_real])) {
    if ($tipo === "imagen") {
      return "La imagen tiene que ser JPG, PNG o WEBP.";
    }
    return "El documento tiene que ser un PDF.";
  }
  // y a las imagenes les pido sus medidas, si no tiene medidas no es imagen de verdad
  if ($tipo === "imagen" && @getimagesize($archivo["tmp_name"]) === false) {
    return "La imagen está dañada o no es una imagen.";
  }
  return "";
}

// guarda el archivo (ya revisado) en su carpeta con un nombre al azar y regresa la ruta pa guardarla en la base
// regresa null si no mandaron archivo
function mover_archivo($campo, $tipo) {
  global $ARCHIVOS;
  $reglas = $ARCHIVOS[$tipo];

  if (!isset($_FILES[$campo]) || $_FILES[$campo]["error"] === UPLOAD_ERR_NO_FILE) {
    return null;
  }
  $archivo = $_FILES[$campo];
  $tipo_real = (new finfo(FILEINFO_MIME_TYPE))->file($archivo["tmp_name"]);
  $extension = $reglas["tipos"][$tipo_real];

  // el nombre al azar es pa que no se encimen dos archivos con el mismo nombre y nadie adivine los nombres
  $nombre = bin2hex(random_bytes(16)) . "." . $extension;
  $carpeta = __DIR__ . "/../" . $reglas["carpeta"];
  if (!is_dir($carpeta)) {
    mkdir($carpeta, 0755, true);
  }
  if (!move_uploaded_file($archivo["tmp_name"], $carpeta . "/" . $nombre)) {
    throw new RuntimeException("No se pudo mover el archivo a $carpeta");
  }
  return $reglas["carpeta"] . "/" . $nombre;
}

// borra un archivo de la carpeta subidas (cuando se borra o se cambia una publicacion)
function borrar_archivo($ruta) {
  // nomas borro cosas que esten dentro de subidas/, por si las dudas
  if ($ruta && strpos($ruta, "subidas/") === 0 && strpos($ruta, "..") === false) {
    $completa = __DIR__ . "/../" . $ruta;
    if (is_file($completa)) {
      unlink($completa);
    }
  }
}

// pa imprimir texto en el html sin que se cuele codigo (convierte < > " en texto normal)
function e($texto) {
  return htmlspecialchars((string) $texto, ENT_QUOTES, "UTF-8");
}
