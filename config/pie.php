<?php
// la parte de abajo de las paginas de php: el pie y los scripts
// antes de incluirlo se pone $scripts con los js de esa pagina
?>
      <footer class="pie">Proyecto escolar · GTA V es de Rockstar Games</footer>
    </div>

    <?php if (!empty($con_editor)): ?>
    <!-- summernote necesita jquery, y jquery tiene que ir ANTES que bootstrap pa que bootstrap le agregue sus tooltips -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <?php endif; ?>
    <!-- el bundle de bootstrap trae el js de los modales -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- sweetalert2 pa las ventanitas bonitas -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.12.4/dist/sweetalert2.all.min.js"></script>
    <?php if (!empty($con_editor)): ?>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-es-ES.min.js"></script>
    <?php endif; ?>
    <?php foreach ($scripts ?? [] as $script): ?>
    <!-- el ?v= es la fecha en que cambio el archivo, asi el navegador baja el nuevo y no usa el viejo guardado -->
    <script src="<?= e($script) ?>?v=<?= filemtime(__DIR__ . "/../" . $script) ?>"></script>
    <?php endforeach; ?>
  </body>
</html>
