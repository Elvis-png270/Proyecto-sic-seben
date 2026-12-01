<?php
// el menu de siempre (el de las paginas normales) pero en php
// si ya iniciaste sesion en vez de "Entrar" sale "Mi panel"
// antes de incluirlo se pone $actual con el nombre del archivo de la pagina (pa pintarla en verde)
$paginas = [
  "index.html" => ["fa-user-group", "Personajes"],
  "soundtrack.html" => ["fa-radio", "Soundtrack"],
  "historia.html" => ["fa-book-open", "Historia"],
  "gtavi.html" => ["fa-gamepad", "GTA VI"],
  "quiz.html" => ["fa-circle-question", "Quiz"],
  "contacto.html" => ["fa-envelope", "Contacto"],
  "nosotros.html" => ["fa-user", "Nosotros"],
  "comunidad.php" => ["fa-users", "Comunidad"]
];
if (isset($_SESSION["usuario_id"])) {
  $paginas["panel.php"] = ["fa-gauge", "Mi panel"];
} else {
  $paginas["login.php"] = ["fa-right-to-bracket", "Entrar"];
}
?>
      <header>
        <nav class="menu d-flex flex-wrap gap-2">
          <?php foreach ($paginas as $archivo => [$icono, $nombre]): ?>
          <a href="<?= $archivo ?>"<?= $archivo === $actual ? ' class="actual"' : '' ?>><i class="fa-solid <?= $icono ?>"></i> <?= $nombre ?></a>
          <?php endforeach; ?>
        </nav>
      </header>
