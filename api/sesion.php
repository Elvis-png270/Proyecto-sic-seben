<?php
// dice quien esta conectado (o que nadie), sirve pa saber si la sesion sigue abierta
// GET api/sesion.php

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
require __DIR__ . "/../config/sesion.php";

$usuario = usuario_actual();
if (!$usuario) {
  responder(200, ["ok" => true, "conectado" => false]);
}
responder(200, ["ok" => true, "conectado" => true, "usuario" => $usuario]);
