<?php
// includes/layout_top.php
// Prasa: $CATEGORIES (array) un, ja vajag, $PAGE_TITLE (string)
?><!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title><?= isset($PAGE_TITLE) ? htmlspecialchars($PAGE_TITLE, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . " — " : "" ?>Pasaku māja</title>
  <meta name="description" content="Pasakas pa noskaņām. Saraksti, anotācijas un pilns teksts." />
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <div class="bg-sparkles" aria-hidden="true"></div>

  <header class="site-header">
    <div class="wrap header-inner">
      <a class="brand" href="index.php" aria-label="Uz sākumu">
        <span class="brand-mark" aria-hidden="true">✨</span>
        <span class="brand-text">Pasaku māja</span><h6>neviens</h6><h5>MI</h5><h6>rīks nav iesaistīts šo pasaku teksta radīšanā</h6>
      </a>

      <nav class="top-nav" aria-label="Kategorijas">
        <?php if (!empty($CATEGORIES)): ?>
          <?php foreach ($CATEGORIES as $cat): ?>
            <a class="nav-pill" href="category.php?cat=<?= rawurlencode($cat) ?>"><?= category_emoji($cat) ?> <?= h(category_label($cat)) ?></a>
          <?php endforeach; ?>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <main class="site-main">
