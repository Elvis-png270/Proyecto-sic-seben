<?php
// la lista de usuarios, NOMAS PARA ADMIN
// si un usuario normal escribe esta direccion a mano, pagina_privada lo regresa al panel
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

$yo = pagina_privada($conexion, "admin");
$csrf = $_SESSION["csrf"];

$titulo = "Usuarios";
$actual = "usuarios.php";
$scripts = ["comun.js", "usuarios.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_panel.php";
?>
      <main>
        <section class="encabezado">
          <p class="eyebrow">PANEL · SOLO ADMIN</p>
          <h1 class="titulo">Usuarios.</h1>
          <p class="intro">Edita el nombre, el correo o el rol de cada cuenta, o bórrala. Si borras a alguien, también se borran sus publicaciones.</p>
        </section>

        <section class="seccion caja">
          <!-- table-responsive hace que la tabla se pueda deslizar de lado en el cel en vez de desbordarse -->
          <div class="table-responsive">
            <table class="table tabla">
              <thead>
                <tr>
                  <th>NOMBRE</th>
                  <th>CORREO</th>
                  <th>ROL</th>
                  <th>PUBLICACIONES</th>
                  <th>DESDE</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="filas">
                <tr><td colspan="6" class="text-center">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
