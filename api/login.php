<?php
// LOGIN: recibe correo y clave, los revisa contra la base y si estan bien abre la sesion
// POST api/login.php   { "correo": "...", "clave": "..." }

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  responder(405, ["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
}

$datos = leer_json();
$correo = trim($datos["correo"] ?? "");
$clave = $datos["clave"] ?? "";

if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || !is_string($clave) || $clave === "") {
  responder(400, ["ok" => false, "error" => "Escribe tu correo y tu contraseña."]);
}

// ---------- bloqueo por muchos intentos ----------
// cuento los intentos fallidos de los ultimos 15 minutos, por correo y por ip
// 5 malos pa la misma cuenta, o 30 desde la misma compu = bloqueado hasta que pasen los 15 minutos
// se guardan en la base (tabla intentos_login) asi aunque borre la cookie sigue bloqueado
const MAX_POR_CORREO = 5;
const MAX_POR_IP = 30;
$ip = $_SERVER["REMOTE_ADDR"] ?? "desconocida";

try {
  // de paso borro los intentos viejos (de hace mas de un dia) pa que la tabla no crezca y crezca
  $conexion->exec("DELETE FROM intentos_login WHERE fecha < NOW() - INTERVAL 1 DAY");

  $consulta = $conexion->prepare(
    "SELECT
       SUM(correo = :correo) AS por_correo,
       SUM(ip = :ip) AS por_ip
     FROM intentos_login
     WHERE fecha > NOW() - INTERVAL 15 MINUTE AND (correo = :correo2 OR ip = :ip2)"
  );
  $consulta->execute([":correo" => $correo, ":ip" => $ip, ":correo2" => $correo, ":ip2" => $ip]);
  $intentos = $consulta->fetch();
} catch (PDOException $e) {
  error_log($e->getMessage());
  responder(500, ["ok" => false, "error" => "No se pudo revisar tu cuenta, intenta otra vez."]);
}

if ((int) $intentos["por_correo"] >= MAX_POR_CORREO || (int) $intentos["por_ip"] >= MAX_POR_IP) {
  responder(429, ["ok" => false, "error" => "Demasiados intentos fallidos. Espera 15 minutos y vuelve a intentar."]);
}

try {
  $consulta = $conexion->prepare("SELECT id, nombre, correo, clave, rol FROM usuarios WHERE correo = :correo");
  $consulta->execute([":correo" => $correo]);
  $usuario = $consulta->fetch();
} catch (PDOException $e) {
  error_log($e->getMessage());
  responder(500, ["ok" => false, "error" => "No se pudo revisar tu cuenta, intenta otra vez."]);
}

// password_verify compara la clave que escribio con el hash guardado
// el mensaje es el mismo si no existe el correo o si la clave esta mal, asi no doy pistas de que correos existen
if (!$usuario || !password_verify($clave, $usuario["clave"])) {
  // apunto el intento fallido en la base
  try {
    $consulta = $conexion->prepare("INSERT INTO intentos_login (correo, ip) VALUES (:correo, :ip)");
    $consulta->execute([":correo" => $correo, ":ip" => $ip]);
  } catch (PDOException $e) {
    error_log($e->getMessage());
  }
  responder(401, ["ok" => false, "error" => "Correo o contraseña incorrectos."]);
}

// entro bien, le borro sus intentos fallidos pa que empiece de cero
try {
  $consulta = $conexion->prepare("DELETE FROM intentos_login WHERE correo = :correo");
  $consulta->execute([":correo" => $correo]);
} catch (PDOException $e) {
  error_log($e->getMessage());
}

iniciar_sesion($usuario);

// le regreso sus datos (sin la clave) y el token csrf pa que lo use en lo demas
responder(200, [
  "ok" => true,
  "usuario" => ["id" => (int) $usuario["id"], "nombre" => $usuario["nombre"], "rol" => $usuario["rol"]],
  "csrf" => $_SESSION["csrf"]
]);
