<?php
// aqui se conecta php con la base de datos, todos los php (api y paginas) usan este
// asi si cambia la contraseña nomas la cambio aqui y no en todos lados

// los datos de xampp: el servidor es la misma compu (localhost), el usuario es root y no tiene contraseña
$servidor = "localhost";
$base = "gta_v";
$usuario = "root";
$clave = "";

// en el hosting los datos son otros, entonces si existe este archivo uso esos
// ese archivo NO se sube a github (esta en el .gitignore) pa que nadie vea la contraseña
// (pero si estoy en mi compu con xampp, o sea localhost, sigo usando los de xampp)
$en_mi_compu = ($_SERVER["SERVER_NAME"] ?? "localhost") == "localhost";
if (!$en_mi_compu && file_exists(__DIR__ . "/datos_hosting.php")) {
  require __DIR__ . "/datos_hosting.php";
}

// PDO es la forma de php pa hablar con la base de datos
// el try es pa que si falla la conexion no truene todo, sino que caiga en el catch
try {
  $conexion = new PDO(
    "mysql:host=$servidor;dbname=$base;charset=utf8mb4",
    $usuario,
    $clave,
    [
      // si una consulta falla que avise con un error (excepcion) en vez de quedarse callado
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      // que los resultados salgan como lista con nombre de columna (nombre, mensaje...)
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      // que las consultas preparadas sean de verdad (las prepara mysql y no php)
      PDO::ATTR_EMULATE_PREPARES => false
    ]
  );
} catch (PDOException $e) {
  // el error de verdad se guarda en el log, al usuario no se lo enseño porque puede traer datos de la base
  http_response_code(500);
  // si me llamo la api contesto json, si me llamo una pagina enseño un mensajito
  if (defined("ES_API")) {
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["ok" => false, "error" => "No se pudo conectar a la base de datos."], JSON_UNESCAPED_UNICODE);
  } else {
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Sin conexión</title></head>";
    echo "<body style='font-family:Arial;padding:40px;background:#f5efe3'><h1>No se pudo conectar a la base de datos</h1>";
    echo "<p>Revisa que MySQL esté prendido en XAMPP y vuelve a intentar.</p><p><a href='index.html'>Regresar al inicio</a></p></body></html>";
  }
  exit;
}
