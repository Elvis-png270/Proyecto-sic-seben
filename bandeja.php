<?php
// los mensajes del formulario de contacto, NOMAS PARA ADMIN
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

$yo = pagina_privada($conexion, "admin");
$csrf = $_SESSION["csrf"];

$titulo = "Mensajes";
$actual = "bandeja.php";
$scripts = ["comun.js", "bandeja.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_panel.php";
?>
      <main>
        <section class="encabezado">
          <p class="eyebrow">PANEL · SOLO ADMIN</p>
          <h1 class="titulo">Mensajes.</h1>
          <p class="intro">Lo que la gente mandó desde la página de Contacto. Aquí sí se ve el correo.</p>
        </section>

        <section class="seccion caja">
          <div class="table-responsive">
            <table class="table tabla">
              <thead>
                <tr>
                  <th>FECHA</th>
                  <th>NOMBRE</th>
                  <th>CORREO</th>
                  <th>PERSONAJE</th>
                  <th>LE GUSTÓ</th>
                  <th>¿TERMINÓ?</th>
                  <th>MENSAJE</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="filas">
                <tr><td colspan="8" class="text-center">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
