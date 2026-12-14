<?php

require_once __DIR__ . '/includes/bootstrap.php';

$PAGE_TITLE = "Sākums";
require_once __DIR__ . '/includes/layout_top.php';

// Jaunākā pasaka (pēc datuma + ID)
$latest = null;
try {
    $stmt = $pdo->query("SELECT ID, category, author, text, content, time FROM table1 ORDER BY time DESC, ID DESC LIMIT 1");
    $latest = $stmt->fetch();
} catch (Throwable $e) {
    $latest = null;
}

// Pastāvīgie teksti "laukiem" (ne textarea)
$BUBBLES = [
  [
    'tone' => 'sun',
    'title' => 'Realitāte',
    'text'  => 'Neziņa par nākotni ir realitāte. Tu to nezini. Un bailes šo faktu neatceļ.'
  ],
  [
    'tone' => 'mint',
    'title' => 'Vienkārši tāpat',
    'text'  => 'Dažreiz pietiek ar vienu teikumu, lai vakars kļūtu vieglāks.'
  ],
  [
    'tone' => 'lilac',
    'title' => 'Klusais varonis',
    'text'  => 'Tas, ko nepamana, nereti izrādās izšķirošais.'
  ],
  [
    'tone' => 'peach',
    'title' => 'Īsums',
    'text'  => 'Pasaka, beidzas ātrāk nekā šaubas. Bet paliek ilgāk.'
  ],
  [
    'tone' => 'sky',
    'title' => 'Rīt',
    'text'  => 'Ja šodien nepietika, rīt būs vēl.'
  ],
];
?>

<section class="home-hero" aria-label="Galvenā sadaļa">
  <div class="wrap home-grid">
    <div class="home-left">
      <h1 class="home-title">Īsās pasakas?</h1>
      <p class="home-sub">
        Vārdus nevajag daudz, vajag īstos. Izvēlies noskaņu un atver pasaku.
      </p>

      <div class="panel card panel-info">
        <div class="panel-kicker">Kāpēc pasakas</div>
        <div class="panel-body">
          Pasakas mēdz melot, lai pateiktu patiesību.
          Dzīve notiek mirkļos, nevis stāstos bez gala.
          Šīs ir īsas pasakas — lasāmas dažās minūtēs, lai nākamais mirklis nepaietu garām.
        </div>
      </div>

      <div class="panel card panel-latest">
        <?php if ($latest): ?>
          <div class="panel-kicker">Jaunākā pasaka sākas tā:</div>
          <div class="latest-row">
            <div class="latest-title">
              <span class="chip" aria-hidden="true"><?= category_emoji($latest['category']) ?></span>
              <span><?= h($latest['text']) ?></span>
            </div>
            <div class="latest-meta"><?= h(category_label($latest['category'])) ?> • <?= h($latest['time']) ?> • <?= h($latest['author']) ?></div>
          </div>
          <p class="latest-excerpt"><?= h(first_sentences($latest['content'], 2)) ?></p>
          <a class="link-cta" href="story.php?id=<?= (int)$latest['ID'] ?>">Lasīt tālāk →</a>
        <?php else: ?>
          <div class="panel-kicker">Jaunākā pasaka</div>
          <p class="latest-excerpt">Neizdevās ielādēt jaunāko pasaku. Pārbaudi DB pieslēgumu un tabulu <code>table1</code>.</p>
        <?php endif; ?>
      </div>
    </div>

    <aside class="home-right" aria-label="Kategorijas">
      <div class="right-head">
        <h2 class="right-title">Pasaku sajūtas</h2>
        <p class="right-sub">Nospied pogu — atvērsies saraksts ar PASAKĀM.</p>
      </div>

      <nav class="doors" aria-label="Kategoriju pogas">
        <?php foreach ($CATEGORIES as $cat): ?>
          <a class="door" href="category.php?cat=<?= rawurlencode($cat) ?>">
            <span class="door-icon" aria-hidden="true"><?= category_emoji($cat) ?></span>
            <span class="door-label"><?= h(category_label($cat)) ?></span>
            <span class="door-arrow" aria-hidden="true">→</span>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="micro-hint" role="note">
        <span aria-hidden="true">🪶</span>
        <span><strong>Padoms:</strong> sarakstā nospied virsrakstu, lai atvērtu pilno pasaku.</span>
      </div>
    </aside>
  </div>
</section>

<section class="bubbles" aria-label="Teksta lauki (dekoratīvi)">
  <div class="wrap">
    <div class="bubbles-head">
      <h2 class="bubbles-title">Slēptā informācija (tikai informatīvi)</h2>
      <p class="bubbles-sub">Teksts mainās. Šad un tad. Laukumi nē.</p>
    </div>

    <div class="bubbles-grid" data-bubbles>
      <?php foreach ($BUBBLES as $b): ?>
        <div class="bubble" data-bubble data-tone="<?= h($b['tone']) ?>">
          <div class="bubble-title"><?= h($b['title']) ?></div>
          <div class="bubble-text"><?= h($b['text']) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/layout_bottom.php'; ?>
