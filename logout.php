<?php
// el boton de "Salir" del panel trae aqui
// borra la sesion y te regresa al login
require __DIR__ . "/config/sesion.php";

session_destroy();
header("Location: login.php?salio=1");
exit;
