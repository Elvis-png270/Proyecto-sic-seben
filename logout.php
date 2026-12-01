<?php
// el boton de "Salir" del panel trae aqui
// borra la sesion, la cookie, y te regresa al login
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/sesion.php";

cerrar_sesion();
header("Location: login.php?salio=1");
exit;
