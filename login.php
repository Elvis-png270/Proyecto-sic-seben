<?php
// la pagina pa iniciar sesion
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

// si ya tienes sesion no tiene caso que veas el login, te mando al panel
if (usuario_actual($conexion)) {
  header("Location: panel.php");
  exit;
}

$titulo = "Entrar";
$actual = "login.php";
$scripts = ["comun.js", "cuenta.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_sitio.php";
?>
      <main>
        <section class="encabezado mx-auto text-center">
          <p class="eyebrow">GRAND THEFT AUTO V · TU CUENTA</p>
          <h1 class="titulo">Entra al panel.</h1>
        </section>

        <section class="seccion">
          <!-- el data-tipo le dice a cuenta.js que este formulario es el del login -->
          <form id="form-cuenta" data-tipo="login" class="caja caja-cuenta" novalidate>
            <div class="mb-3">
              <label for="correo" class="form-label"><i class="fa-solid fa-at"></i> Correo</label>
              <input type="email" id="correo" class="form-control" required maxlength="120" autocomplete="email">
              <div class="invalid-feedback">Escribe un correo válido.</div>
            </div>
            <div class="mb-4">
              <label for="clave" class="form-label"><i class="fa-solid fa-lock"></i> Contraseña</label>
              <input type="password" id="clave" class="form-control" required autocomplete="current-password">
              <div class="invalid-feedback">Escribe tu contraseña.</div>
            </div>
            <button type="submit" class="boton w-100"><i class="fa-solid fa-right-to-bracket"></i> Entrar</button>
            <p class="mt-4 text-center">¿No tienes cuenta? <a class="link-cuenta" href="registro.php">Regístrate aquí</a></p>
          </form>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
