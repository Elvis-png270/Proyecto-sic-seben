<?php
// cierra la sesion pero contestando json (pa postman), el de las paginas es logout.php de afuera
// POST api/logout.php

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
api_sin_pantallazos();
require __DIR__ . "/../config/sesion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  responder(405, ["ok" => false, "error" => "Solo se aceptan envíos por POST."]);
}

cerrar_sesion();
responder(200, ["ok" => true, "mensaje" => "Sesión cerrada."]);
