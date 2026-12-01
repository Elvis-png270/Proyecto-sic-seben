<?php
// el inicio del panel (pagina privada): un resumen con numeritos y atajos
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

// si no hay sesion pagina_privada te manda al login
$yo = pagina_privada($conexion);
$csrf = $_SESSION["csrf"];

// cuento cosas pa los cuadritos del resumen
try {
  $consulta = $conexion->prepare("SELECT COUNT(*) FROM publicaciones WHERE usuario_id = :id");
  $consulta->execute([":id" => $yo["id"]]);
  $mias = (int) $consulta->fetchColumn();
  $todas = (int) $conexion->query("SELECT COUNT(*) FROM publicaciones")->fetchColumn();
  $usuarios = (int) $conexion->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
  $mensajes = (int) $conexion->query("SELECT COUNT(*) FROM mensajes")->fetchColumn();
} catch (PDOException $e) {
  error_log($e->getMessage());
  $mias = $todas = $usuarios = $mensajes = 0;
}

$titulo = "Panel";
$actual = "panel.php";
$scripts = ["comun.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_panel.php";
?>
      <main>
        <section class="encabezado">
          <p class="eyebrow">PANEL · <?= $yo["rol"] === "admin" ? "ADMINISTRADOR" : "USUARIO" ?></p>
          <h1 class="titulo">¿Qué onda, <?= e($yo["nombre"]) ?>?</h1>
          <p class="intro">
            <?php if ($yo["rol"] === "admin"): ?>
              Como admin puedes editar o borrar cualquier publicación, editar o borrar a los usuarios (nombre, correo y rol) y leer los mensajes de contacto.
            <?php else: ?>
              Aquí puedes subir tus publicaciones sobre GTA V con imagen, PDF y texto con formato. Solo tú (y los admins) pueden editarlas.
            <?php endif; ?>
          </p>
        </section>

        <!-- los cuadritos: 2 por fila en cel, 4 en compu -->
        <section class="seccion row g-3">
          <div class="col-6 col-lg-3">
            <a class="cuadrito" href="publicaciones.php">
              <i class="fa-solid fa-pen-nib"></i>
              <p class="numero"><?= $mias ?></p>
              <p class="nombre-cuadrito">Mis publicaciones</p>
            </a>
          </div>
          <div class="col-6 col-lg-3">
            <a class="cuadrito" href="comunidad.php">
              <i class="fa-solid fa-newspaper"></i>
              <p class="numero"><?= $todas ?></p>
              <p class="nombre-cuadrito">En la comunidad</p>
            </a>
          </div>
          <?php if ($yo["rol"] === "admin"): ?>
          <div class="col-6 col-lg-3">
            <a class="cuadrito" href="usuarios.php">
              <i class="fa-solid fa-users-gear"></i>
              <p class="numero"><?= $usuarios ?></p>
              <p class="nombre-cuadrito">Usuarios</p>
            </a>
          </div>
          <div class="col-6 col-lg-3">
            <a class="cuadrito" href="bandeja.php">
              <i class="fa-solid fa-inbox"></i>
              <p class="numero"><?= $mensajes ?></p>
              <p class="nombre-cuadrito">Mensajes de contacto</p>
            </a>
          </div>
          <?php endif; ?>
        </section>

        <section class="seccion">
          <a class="boton" href="publicaciones.php?nueva=1"><i class="fa-solid fa-plus"></i> Nueva publicación</a>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
