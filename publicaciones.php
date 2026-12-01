<?php
// el CRUD de publicaciones en el panel (pagina privada)
// el html nomas pone la estructura, publicaciones.js le pide los datos a la api con AJAX
require __DIR__ . "/config/funciones.php";
require __DIR__ . "/config/conexion.php";
require __DIR__ . "/config/sesion.php";

$yo = pagina_privada($conexion);
$csrf = $_SESSION["csrf"];

$titulo = "Publicaciones";
$actual = "publicaciones.php";
$con_editor = true;
$scripts = ["comun.js", "publicaciones.js"];
require __DIR__ . "/config/cabeza.php";
require __DIR__ . "/config/menu_panel.php";
?>
      <main>
        <!-- el js lee de aqui si soy admin pa saber que lista pedir -->
        <section class="encabezado" id="encabezado" data-rol="<?= e($yo["rol"]) ?>">
          <p class="eyebrow">PANEL · PUBLICACIONES</p>
          <h1 class="titulo"><?= $yo["rol"] === "admin" ? "Todas las publicaciones." : "Mis publicaciones." ?></h1>
          <p class="intro">Crea, edita o borra publicaciones con imagen, PDF y texto con formato. Salen en la página de Comunidad.</p>
        </section>

        <section class="seccion">
          <button type="button" class="boton" id="boton-nueva"><i class="fa-solid fa-plus"></i> Nueva publicación</button>
        </section>

        <!-- aqui el js pinta las tarjetas: 1 por fila en cel, 2 en tablet, 3 en compu -->
        <section class="seccion">
          <p class="vacio" id="vacio">Cargando publicaciones...</p>
          <div class="row g-4" id="lista"></div>
        </section>
      </main>

      <!-- el modal es la ventana que sale encima con el formulario, sirve pa crear y pa editar -->
      <div class="modal fade" id="modal" tabindex="-1" aria-labelledby="modal-titulo" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
          <div class="modal-content">
            <!-- el enctype multipart es pa que el formulario pueda llevar archivos -->
            <form id="formulario" enctype="multipart/form-data" novalidate>
              <div class="modal-header">
                <h2 class="modal-title" id="modal-titulo">Nueva publicación</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
              </div>

              <div class="modal-body">
                <div class="row g-3">
                  <div class="col-12 col-md-8">
                    <label for="titulo" class="form-label"><i class="fa-solid fa-heading"></i> Título</label>
                    <input type="text" id="titulo" name="titulo" class="form-control" required minlength="5" maxlength="100">
                    <div class="invalid-feedback">El título debe tener de 5 a 100 letras.</div>
                  </div>

                  <div class="col-12 col-md-4">
                    <label for="personaje" class="form-label"><i class="fa-solid fa-star"></i> Personaje</label>
                    <select id="personaje" name="personaje" class="form-select" required>
                      <option value="">Escoge uno...</option>
                      <?php foreach ($PERSONAJES as $personaje): ?>
                      <option value="<?= e($personaje) ?>"><?= e($personaje) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Escoge un personaje.</div>
                  </div>

                  <!-- el editor de texto enriquecido, summernote convierte este textarea en el editor -->
                  <div class="col-12">
                    <label for="contenido" class="form-label"><i class="fa-solid fa-align-left"></i> Contenido</label>
                    <textarea id="contenido" name="contenido"></textarea>
                    <div class="invalid-feedback d-block d-none" id="error-contenido">Escribe por lo menos 20 letras.</div>
                  </div>

                  <div class="col-12 col-md-6">
                    <label for="imagen" class="form-label"><i class="fa-solid fa-image"></i> Imagen (JPG, PNG o WEBP, máx. 2 MB)</label>
                    <!-- el accept nomas filtra lo que te enseña al escoger, la validacion de verdad la hacen el js y el php -->
                    <input type="file" id="imagen" name="imagen" class="form-control" accept="image/jpeg,image/png,image/webp">
                    <div class="invalid-feedback" id="error-imagen">Sube una imagen JPG, PNG o WEBP de máximo 2 MB.</div>
                    <img id="vista-previa" class="vista-previa d-none" alt="Vista previa de la imagen">
                  </div>

                  <div class="col-12 col-md-6">
                    <label for="pdf" class="form-label"><i class="fa-solid fa-file-pdf"></i> PDF (opcional, máx. 5 MB)</label>
                    <input type="file" id="pdf" name="pdf" class="form-control" accept="application/pdf">
                    <div class="invalid-feedback">El documento debe ser PDF de máximo 5 MB.</div>
                    <!-- esto sale nomas al editar si ya tenia pdf -->
                    <div id="pdf-actual" class="form-text d-none">
                      <a href="#" target="_blank" id="link-pdf-actual"><i class="fa-solid fa-file-pdf"></i> Ver PDF actual</a>
                      <div class="form-check mt-1">
                        <input class="form-check-input" type="checkbox" id="quitar-pdf">
                        <label class="form-check-label" for="quitar-pdf">Quitar el PDF</label>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="modal-footer">
                <button type="button" class="boton boton-blanco" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="boton" id="boton-guardar"><i class="fa-solid fa-floppy-disk"></i> Guardar</button>
              </div>
            </form>
          </div>
        </div>
      </div>
<?php require __DIR__ . "/config/pie.php"; ?>
