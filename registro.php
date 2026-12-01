<?php
// la pagina pa crear una cuenta nueva
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

if (usuario_actual($conexion)) {
  header("Location: panel.php");
  exit;
}

$titulo = "Registro";
$actual = "login.php";
$scripts = ["comun.js", "cuenta.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_sitio.php";
?>
      <main>
        <section class="encabezado mx-auto text-center">
          <p class="eyebrow">GRAND THEFT AUTO V · CUENTA NUEVA</p>
          <h1 class="titulo">Únete a la banda.</h1>
        </section>

        <section class="seccion">
          <form id="form-cuenta" data-tipo="registro" class="caja caja-cuenta" novalidate>
            <div class="mb-3">
              <label for="nombre" class="form-label"><i class="fa-solid fa-user"></i> Nombre</label>
              <input type="text" id="nombre" class="form-control" required minlength="3" maxlength="40" autocomplete="name">
              <div class="invalid-feedback">Tu nombre debe tener de 3 a 40 letras.</div>
            </div>
            <div class="mb-3">
              <label for="correo" class="form-label"><i class="fa-solid fa-at"></i> Correo</label>
              <input type="email" id="correo" class="form-control" required maxlength="120" autocomplete="email">
              <div class="invalid-feedback">Escribe un correo válido.</div>
            </div>
            <div class="mb-3">
              <label for="clave" class="form-label"><i class="fa-solid fa-lock"></i> Contraseña</label>
              <!-- el pattern pide por lo menos una letra y un numero -->
              <input type="password" id="clave" class="form-control" required minlength="8" maxlength="72" pattern="(?=.*[A-Za-z])(?=.*[0-9]).{8,72}" autocomplete="new-password">
              <div class="form-text">Mínimo 8 caracteres, con letras y números.</div>
              <div class="invalid-feedback">Mínimo 8 caracteres, con letras y números.</div>
            </div>
            <div class="mb-4">
              <label for="clave2" class="form-label"><i class="fa-solid fa-lock"></i> Repite la contraseña</label>
              <input type="password" id="clave2" class="form-control" required autocomplete="new-password">
              <div class="invalid-feedback">Las contraseñas no son iguales.</div>
            </div>
            <button type="submit" class="boton w-100"><i class="fa-solid fa-user-plus"></i> Crear cuenta</button>
            <p class="mt-4 text-center">¿Ya tienes cuenta? <a class="link-cuenta" href="login.php">Entra aquí</a></p>
          </form>
        </section>
      </main>
<?php require __DIR__ . "/config/pie.php"; ?>
