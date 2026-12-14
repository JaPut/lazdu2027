<?php
// category.php (FIXED)
// Rāda pasakas tikai izvēlētajai kategorijai (bez "klusā" fallback uz SatRaucošās)

require_once __DIR__ . '/config/database.php';
$pdo = Database::connect();

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function normalize_ascii(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    $s = preg_replace('/[\s\-_]+/u', '', $s);
    $s = str_replace(['[',']'], '', $s);
    // Latviešu diakritikas -> ASCII (lai salīdzinātu "Nesaprotamas" vs "NeSaprotamās")
    $map = ['ā'=>'a','č'=>'c','ē'=>'e','ģ'=>'g','ī'=>'i','ķ'=>'k','ļ'=>'l','ņ'=>'n','ō'=>'o','ŗ'=>'r','š'=>'s','ū'=>'u','ž'=>'z'];
    $s = strtr($s, $map);
    $s = preg_replace('/[^a-z0-9]+/u', '', $s);
    return $s;
}

function db_category(PDO $pdo, string $cat): string {
    $cat = trim($cat);
    if ($cat === '') return '';

    // UI -> DB (pielāgo, ja vēlies)
    $map = [
        'NeNopietnās' => 'Nenopietnas',
        'NeSaprotamās' => 'Nesaprotamas',
        'Prātīgās'     => 'Pamācošās',
        'SatRaucošās'   => 'Sat[R]aucošās', // tavā dumpā ir tieši šādi
        // ja URL jau nāk DB formā:
        'Nenopietnas'   => 'Nenopietnas',
        'Nesaprotamas'  => 'Nesaprotamas',
        'Pamācošās'     => 'Pamācošās',
        'Sat[R]aucošās' => 'Sat[R]aucošās',
        'Satraucošās'   => 'Sat[R]aucošās',
    ];

    $guess = $map[$cat] ?? $cat;

    // Ja DB jau satur šo vērtību — viss.
    $cats = $pdo->query("SELECT DISTINCT category FROM table1")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array($guess, $cats, true)) return $guess;

    // Pretējā gadījumā mēģinām "gudru" saskaņošanu (bez diakritikām, bez [] u.c.)
    $want = normalize_ascii($cat);
    foreach ($cats as $c) {
        if (normalize_ascii($c) === $want) return $c;
    }
    return $guess;
}

function nice_label(string $dbCat): string {
    // DB -> skaists nosaukums
    $labels = [
        'Nenopietnas'   => 'NeNopietnās',
        'Nesaprotamas'  => 'NeSaprotamās',
        'Pamācošās'     => 'Prātīgās',
        'Sat[R]aucošās' => 'SatRaucošās',
        'SatRaucošās'   => 'SatRaucošās',
        'Satraucošās'   => 'SatRaucošās',
    ];
    return $labels[$dbCat] ?? $dbCat;
}

$catRaw = (string)($_GET['cat'] ?? '');
$dbCat  = db_category($pdo, $catRaw);

if ($dbCat === '') {
    http_response_code(400);
    echo "Nav norādīta kategorija (cat=...).";
    exit;
}

$stmt = $pdo->prepare("SELECT ID, category, author, text, content, time
                       FROM table1
                       WHERE TRIM(category) = :cat
                       ORDER BY time DESC, ID DESC");
$stmt->execute([':cat' => $dbCat]);
$rows = $stmt->fetchAll();
?>
<!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h(nice_label($dbCat)) ?> — Pasakas</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="topbar">
    <div class="wrap topbar-inner">
      <a class="brand" href="index.php">Pasaku māja</a>
      <div class="topbar-spacer"></div>
      <a class="pill" href="index.php">Sākums</a>
    </div>
  </header>

  <main class="page">
    <div class="wrap">
      <h1 class="page-title"><?= h(nice_label($dbCat)) ?></h1>

      <?php if (!$rows): ?>
        <div class="card">
          <h2 class="card-title">Šeit šobrīd klusums</h2>
          <p class="card-text">Kategorijā <strong><?= h($catRaw) ?></strong> (DB: <code><?= h($dbCat) ?></code>) pasakas netika atrastas.</p>
          <p class="card-text">Pārbaudei: phpMyAdmin palaid <code>SELECT DISTINCT category FROM table1;</code></p>
        </div>
      <?php else: ?>
        <div class="story-list">
          <?php foreach ($rows as $r): ?>
            <article class="story-row">
              <a class="story-link" href="story.php?id=<?= (int)$r['ID'] ?>">
                <h2 class="story-title"><?= h($r['text']) ?></h2>
              </a>
              <div class="story-meta">
                <span><?= h($r['time']) ?></span>
                <span>•</span>
                <span><?= h($r['author']) ?></span>
              </div>
              <p class="story-anno">
                <?php
                  // anotācija: līdz 3 teikumiem
                  $content = trim((string)$r['content']);
                  $sent = preg_split('/(?<=[\.\!\?])\s+/u', $content, -1, PREG_SPLIT_NO_EMPTY);
                  $anno = implode(' ', array_slice($sent ?: [$content], 0, 3));
                  echo h($anno);
                ?>
              </p>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div style="margin-top:3vh">
        <a class="btn ghost" href="index.php">← Atpakaļ</a>
      </div>
    </div>
  </main>

  <footer class="footer">
    <div class="wrap">© Pasaku māja</div>
  </footer>
</body>
</html>
