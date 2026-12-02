<?php
// la parte de arriba de todas las paginas de php (el head con bootstrap, iconos, letras y el css)
// antes de incluirlo se pone $titulo, y $con_editor = true en la pagina que usa el editor de texto
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> · GTA V</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Inter:wght@400;500;600&family=Space+Mono&display=swap" rel="stylesheet">
    <link href="https://fonts.cdnfonts.com/css/pricedown" rel="stylesheet">
    <?php if (!empty($con_editor)): ?>
    <!-- summernote es el editor de texto enriquecido (negritas, listas, links...), la version bs5 es la de bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.css" rel="stylesheet">
    <?php endif; ?>
    <link rel="stylesheet" href="panel.css">
  </head>
  <body>
    <div class="container contenedor">
