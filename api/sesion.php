<?php
// dice quien esta conectado (o que nadie), sirve pa postman y pa saber si la sesion sigue viva
// GET api/sesion.php

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/conexion.php";
require __DIR__ . "/../config/sesion.php";

$usuario = usuario_actual($conexion);
if (!$usuario) {
  responder(200, ["ok" => true, "conectado" => false]);
}
responder(200, [
  "ok" => true,
  "conectado" => true,
  "usuario" => ["id" => $usuario["id"], "nombre" => $usuario["nombre"], "rol" => $usuario["rol"]],
  "csrf" => $_SESSION["csrf"]
]);
