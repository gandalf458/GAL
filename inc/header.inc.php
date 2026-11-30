  <header>
    <img class="hdr-img" src="images/gal-banner2.png" alt="GAL logo" width="1120" height="360">
    <div class="hdr-txt">
      <img src="images/blackcat.png" alt="" width="150" height="200">
      <p>GAL 1.1</p>
    </div>
    <?php
    $links = [
      './learn-gal.php'  => 'GAL Home',
      './gal-manual.php' => 'User Manual',
      './gal-rn.php'     => 'Release Notes',
      './gal-ex.php'     => 'Exercises',
      './contact.php'    => 'Contact',
      './assembler.php'  => 'Run GAL',
    ];
    $current = basename(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    ?>
    <nav aria-label="Main" class="mainnav">
      <ul>
        <?php foreach ($links as $href => $label): ?>
          <li><a href="<?= $href ?>"<?= basename($href) === $current ? ' aria-current="page"' : '' ?>><?= $label ?></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
  </header>
