<?php
// el menu del panel, cambia segun el rol (esto es el RBAC: control de acceso por roles)
// el usuario normal nomas ve sus publicaciones, el admin ademas ve usuarios y mensajes
// antes de incluirlo se pone $yo (el usuario conectado) y $actual (el archivo de la pagina)
$opciones = [
  "panel.php" => ["fa-gauge", "Inicio"],
  "publicaciones.php" => ["fa-newspaper", $yo["rol"] === "admin" ? "Publicaciones" : "Mis publicaciones"]
];
if ($yo["rol"] === "admin") {
  $opciones["usuarios.php"] = ["fa-users-gear", "Usuarios"];
  $opciones["bandeja.php"] = ["fa-inbox", "Mensajes"];
}
$opciones["comunidad.php"] = ["fa-users", "Ver comunidad"];
$opciones["index.html"] = ["fa-house", "Ir a la página"];
?>
      <header>
        <p class="barra-usuario">
          <i class="fa-solid fa-circle-user"></i> <?= e($yo["nombre"]) ?>
          <span class="etiqueta-rol <?= $yo["rol"] === "admin" ? "admin" : "" ?>"><?= e($yo["rol"]) ?></span>
        </p>
        <nav class="menu d-flex flex-wrap gap-2">
          <?php foreach ($opciones as $archivo => [$icono, $nombre]): ?>
          <a href="<?= $archivo ?>"<?= $archivo === $actual ? ' class="actual"' : '' ?>><i class="fa-solid <?= $icono ?>"></i> <?= $nombre ?></a>
          <?php endforeach; ?>
          <a href="logout.php" class="salir"><i class="fa-solid fa-right-from-bracket"></i> Salir</a>
        </nav>
      </header>
