<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$row = null;
$error = '';

if ($id <= 0) {
    $error = "Pasaka nav atrasta.";
} else {
    $stmt = $pdo->prepare("SELECT ID, category, author, text, content, time FROM table1 WHERE ID = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();
    if (!$row) $error = "Pasaka nav atrasta.";
}

$PAGE_TITLE = $row ? (string)$row['text'] : "Pasaka";

require_once __DIR__ . '/includes/layout_top.php';
?>

<section class="page">
  <div class="wrap">
    <?php if ($error): ?>
      <div class="card">
        <h1 class="page-title"><?= h($error) ?></h1>
        <p class="card-text">Pārbaudi saiti vai atgriezies uz sākumu.</p>
        <a class="btn" href="index.php">Atpakaļ uz sākumu</a>
      </div>
    <?php else: ?>
      <div class="page-head">
        <div class="crumbs">
          <a class="crumb" href="index.php">Sākums</a>
          <span class="crumb-sep" aria-hidden="true">›</span>
          <a class="crumb" href="category.php?cat=<?= rawurlencode($row['category']) ?>"><?= category_emoji($row['category']) ?> <?= h(category_label($row['category'])) ?></a>
          <span class="crumb-sep" aria-hidden="true">›</span>
          <span class="crumb current"><?= h($row['text']) ?></span>
        </div>

        <h1 class="page-title"><?= h($row['text']) ?></h1>
        <div class="story-meta big">
          <span class="meta-pill"><?= h($row['author']) ?></span>
          <span class="meta-dot" aria-hidden="true">•</span>
          <span class="meta-date"><?= h($row['time']) ?></span>
          <span class="meta-dot" aria-hidden="true">•</span>
          <span class="meta-pill"><?= category_emoji($row['category']) ?> <?= h(category_label($row['category'])) ?></span>
        </div>
      </div>

      <article class="story-full">
        <?= nl2p((string)$row['content']) ?>
      </article>

      <div class="nav-bottom">
        <a class="btn ghost" href="category.php?cat=<?= rawurlencode($row['category']) ?>">← Atpakaļ uz sarakstu</a>
        <a class="btn" href="index.php">Sākums</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
