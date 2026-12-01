<?php
// todo lo de las sesiones ($_SESSION): iniciarla, saber quien esta conectado y cuidar las paginas privadas
// se usa despues de conexion.php porque necesita la base

// cuanto tiempo puede estar alguien sin hacer nada antes de que se le cierre la sesion
const MINUTOS_SIN_MOVERSE = 30;

// la cookie de la sesion:
// httponly = el javascript no la puede leer (si alguien mete un script no se la roba)
// samesite Lax = otras paginas no pueden mandar peticiones con tu sesion
// secure = en el hosting con https nomas viaja cifrada
if (session_status() === PHP_SESSION_NONE) {
  session_name("gtav_sesion");
  session_set_cookie_params([
    "lifetime" => 0,
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off"
  ]);
  session_start();
}

// si lleva mas de 30 minutos sin moverse le cierro la sesion, si no le actualizo la hora
if (isset($_SESSION["usuario_id"])) {
  if (time() - ($_SESSION["ultimo_movimiento"] ?? 0) > MINUTOS_SIN_MOVERSE * 60) {
    cerrar_sesion();
  } else {
    $_SESSION["ultimo_movimiento"] = time();
  }
}

// se llama cuando el login sale bien
function iniciar_sesion($usuario) {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
  }
  // le cambio el id a la sesion pa que nadie pueda usar uno viejo (eso se llama fijacion de sesion)
  session_regenerate_id(true);
  $_SESSION["usuario_id"] = (int) $usuario["id"];
  $_SESSION["ultimo_movimiento"] = time();
  // el token csrf es un codigo al azar que el js manda en cada peticion que cambia algo
  // asi una pagina mala no puede borrar cosas usando tu sesion
  $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

// borra todo lo de la sesion y la cookie (esto lo usa logout.php)
function cerrar_sesion() {
  $_SESSION = [];
  if (ini_get("session.use_cookies")) {
    $datos = session_get_cookie_params();
    setcookie(session_name(), "", time() - 3600, $datos["path"], $datos["domain"], $datos["secure"], $datos["httponly"]);
  }
  if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
  }
}

// regresa el usuario conectado o null
// lo saco de la base cada vez (y no nomas de la sesion) pa que si el admin le cambia el rol o lo borra se note luego luego
function usuario_actual($conexion) {
  if (!isset($_SESSION["usuario_id"])) {
    return null;
  }
  $consulta = $conexion->prepare("SELECT id, nombre, correo, rol FROM usuarios WHERE id = :id");
  $consulta->execute([":id" => $_SESSION["usuario_id"]]);
  $usuario = $consulta->fetch();
  if (!$usuario) {
    cerrar_sesion(); // lo borraron, adios sesion
    return null;
  }
  $usuario["id"] = (int) $usuario["id"];
  return $usuario;
}

// ---------- pa las paginas ----------
// se pone hasta arriba de cada pagina privada
// si no hay sesion te manda al login, y si no tienes el rol te regresa al panel
function pagina_privada($conexion, $rol = null) {
  $usuario = usuario_actual($conexion);
  if (!$usuario) {
    header("Location: login.php?privada=1");
    exit;
  }
  if ($rol !== null && $usuario["rol"] !== $rol) {
    header("Location: panel.php?sin_permiso=1");
    exit;
  }
  return $usuario;
}

// ---------- pa la api ----------
// lo mismo pero contesta json: 401 si no hay sesion y 403 si no tiene permiso
function api_privada($conexion, $rol = null) {
  $usuario = usuario_actual($conexion);
  if (!$usuario) {
    responder(401, ["ok" => false, "error" => "Tienes que iniciar sesión."]);
  }
  if ($rol !== null && $usuario["rol"] !== $rol) {
    responder(403, ["ok" => false, "error" => "No tienes permiso para hacer esto."]);
  }
  return $usuario;
}

// revisa que la peticion traiga el token csrf correcto en el encabezado X-CSRF-Token
function revisar_csrf() {
  $token = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";
  // hash_equals compara sin dar pistas por el tiempo que tarda
  if (empty($_SESSION["csrf"]) || !is_string($token) || !hash_equals($_SESSION["csrf"], $token)) {
    responder(403, ["ok" => false, "error" => "Token de seguridad inválido, recarga la página."]);
  }
}
