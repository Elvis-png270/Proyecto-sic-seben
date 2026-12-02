<?php
// cierra la sesion pero contestando json, el de las paginas es logout.php de afuera
// POST api/logout.php

define("ES_API", true);
require __DIR__ . "/../config/funciones.php";
require __DIR__ . "/../config/sesion.php";

session_destroy();
responder(200, ["ok" => true, "mensaje" => "Sesión cerrada."]);
