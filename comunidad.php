<?php
// la pagina publica de la comunidad: aqui salen todas las publicaciones (cualquiera las puede ver)
// esta la pinta php directo desde la base, sin js
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

try {
  $consulta = $conexion->query(
    "SELECT p.titulo, p.personaje, p.contenido, p.imagen, p.pdf, DATE_FORMAT(p.fecha, '%d/%m/%Y') AS fecha, u.nombre AS autor
     FROM publicaciones p
     JOIN usuarios u ON u.id = p.usuario_id
     ORDER BY p.id DESC"
  );
  $publicaciones = $consulta->fetchAll();
  $error = false;
} catch (PDOException $e) {
  error_log($e->getMessage());
  $publicaciones = [];
  $error = true;
}

$titulo = "Comunidad";
$actual = "comunidad.php";
$scripts = [];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_sitio.php";
?>
      <main>
        <section class="encabezado">
          <p class="eyebrow">GRAND THEFT AUTO V · COMUNIDAD</p>
          <h1 class="titulo">Lo que dice la banda.</h1>
          <p class="intro">Publicaciones de los fans: guías, teorías y opiniones sobre GTA V. ¿Quieres subir la tuya? <a class="link-cuenta" href="<?= isset($_SESSION["usuario_id"]) ? "publicaciones.php?nueva=1" : "registro.php" ?>">Crea una publicación</a>.</p>
        </section>

        <section class="seccion">
          <?php if ($error): ?>
            <p class="vacio">No se pudieron cargar las publicaciones, intenta más tarde.</p>
          <?php elseif (count($publicaciones) === 0): ?>
            <p class="vacio">Todavía no hay publicaciones. ¡Sé el primero!</p>
          <?php else: ?>
          <!-- 1 por fila en cel, 2 en tablet, 3 en compu -->
          <div class="row g-4">
            <?php foreach ($publicaciones as $p): ?>
            <div class="col-12 col-md-6 col-lg-4">
              <article class="tarjeta">
                <img class="tarjeta-imagen" src="<?= e($p["imagen"]) ?>" alt="<?= e($p["titulo"]) ?>" loading="lazy">
                <div class="tarjeta-cuerpo">
                  <span class="personaje align-self-start"><?= e($p["personaje"]) ?></span>
                  <h2 class="tarjeta-titulo"><?= e($p["titulo"]) ?></h2>
                  <p class="tarjeta-datos">por <?= e($p["autor"]) ?> · <?= e($p["fecha"]) ?></p>
                  <!-- el contenido NO pasa por e() porque es html con formato, pero ya se limpio con limpiar_html() al guardarlo -->
                  <div class="contenido-rico"><?= $p["contenido"] ?></div>
                  <?php if ($p["pdf"]): ?>
                  <div class="tarjeta-botones">
                    <a class="boton-chico" href="<?= e($p["pdf"]) ?>" target="_blank"><i class="fa-solid fa-file-pdf"></i> Ver PDF</a>
                  </div>
                  <?php endif; ?>
                </div>
              </article>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
