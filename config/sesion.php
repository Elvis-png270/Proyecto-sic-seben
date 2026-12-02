<?php
// todo lo de las sesiones ($_SESSION): saber quien esta conectado y cuidar las paginas privadas

// prendo la sesion (si no estaba prendida ya)
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// regresa el usuario conectado (id, nombre y rol) o null si nadie ha entrado
function usuario_actual() {
  if (isset($_SESSION["usuario_id"])) {
    return [
      "id" => $_SESSION["usuario_id"],
      "nombre" => $_SESSION["nombre"],
      "rol" => $_SESSION["rol"]
    ];
  }
  return null;
}

// ---------- pa las paginas ----------
// se pone hasta arriba de cada pagina privada
// si no hay sesion te manda al login, y si no tienes el rol te regresa al panel
function pagina_privada($rol = null) {
  $usuario = usuario_actual();
  if (!$usuario) {
    header("Location: login.php?privada=1");
    exit;
  }
  if ($rol != null && $usuario["rol"] != $rol) {
    header("Location: panel.php?sin_permiso=1");
    exit;
  }
  return $usuario;
}

// ---------- pa la api ----------
// lo mismo pero contesta json: 401 si no hay sesion y 403 si no tiene permiso
function api_privada($rol = null) {
  $usuario = usuario_actual();
  if (!$usuario) {
    responder(401, ["ok" => false, "error" => "Tienes que iniciar sesión."]);
  }
  if ($rol != null && $usuario["rol"] != $rol) {
    responder(403, ["ok" => false, "error" => "No tienes permiso para hacer esto."]);
  }
  return $usuario;
}
