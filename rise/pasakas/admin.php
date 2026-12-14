<?php
declare(strict_types=1);

/**
 * UNIVERSĀLS DB ADMIN (vienā failā) — CRUD visām tabulām vienā DB (PDO) [MariaDB fix]
 *
 * - Tabulu izvēle (dropdown)
 * - Saraksts + lapošana
 * - Meklēšana (pa tekstlaukiem; ja ievadīts skaitlis — arī pa skaitliskiem laukiem)
 * - Skatīt / Pievienot / Labot / Dzēst
 * - Automātiska kolonu un PK noteikšana (SHOW FULL COLUMNS + SHOW KEYS)
 *
 * Lietošana:
 *  1) Ieliec failu, piemēram: /admin/db_admin.php
 *  2) Atver: http://localhost/tavsprojekts/admin/db_admin.php
 *
 * Drošība:
 *  - Šis ir admin fails. Neliec publiski internetā bez aizsardzības (parole, IP filtrs u.tml.).
 */

session_start();
ini_set('display_errors', '1');
error_reporting(E_ALL);

$config = [
  'host'    => 'localhost',
  'db'      => 'u811229970_u157595267_pas',
  'user'    => 'u811229970_pasakas',
  'pass'    => '$Aules123',
  'charset' => 'utf8mb4',
  'page_size' => 25,
];

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function pdo(): PDO {
  static $pdo = null;
  global $config;
  if ($pdo instanceof PDO) return $pdo;

  $dsn = "mysql:host={$config['host']};dbname={$config['db']};charset={$config['charset']}";
  try {
    $pdo = new PDO($dsn, $config['user'], $config['pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
  } catch (Throwable $e) {
    http_response_code(500);
    echo "DB kļūda: " . h($e->getMessage());
    exit;
  }
}

function flash_set(string $msg, string $type='ok'): void { $_SESSION['_flash'] = ['msg'=>$msg, 'type'=>$type]; }
function flash_get(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f; }

function csrf_token(): string {
  if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(16));
  return (string)$_SESSION['_csrf'];
}
function csrf_check(?string $t): bool { return is_string($t) && $t !== '' && hash_equals((string)($_SESSION['_csrf'] ?? ''), $t); }

function list_tables(): array {
  // BASE TABLE tikai
  $rows = pdo()->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
  return array_map(fn($r)=> (string)$r[0], $rows);
}

function table_columns(string $table): array {
  $st = pdo()->query("SHOW FULL COLUMNS FROM `{$table}`");
  // Field, Type, Collation, Null, Key, Default, Extra, Privileges, Comment
  return $st->fetchAll();
}

function table_primary_key(string $table): array {
  // MariaDB: SHOW KEYS neatbalsta ORDER BY klauzulu; tāpēc šķirojam PHP pusē.
  $st = pdo()->query("SHOW KEYS FROM `{$table}`");
  $rows = $st->fetchAll();
  $pkRows = array_values(array_filter($rows, fn($r) => (string)($r['Key_name'] ?? '') === 'PRIMARY'));
  usort($pkRows, fn($a, $b) => (int)($a['Seq_in_index'] ?? 0) <=> (int)($b['Seq_in_index'] ?? 0));
  $pk = [];
  foreach ($pkRows as $r) $pk[] = (string)$r['Column_name'];
  return $pk;
}

function distinct_values(string $table, string $col, int $limit=100): array {
  // Droši: $table un $col nāk no DB shēmas (dropdown/kolonu saraksta).
  $sql = "SELECT DISTINCT " . qi($col) . " AS v
          FROM " . qi($table) . "
          WHERE " . qi($col) . " IS NOT NULL AND " . qi($col) . " <> ''
          ORDER BY v
          LIMIT " . (int)$limit;
  $st = pdo()->query($sql);
  $rows = $st->fetchAll();
  return array_values(array_map(fn($r) => (string)$r['v'], $rows));
}


function qi(string $name): string {
  // identifikatora quoting (pēc whitelist pārbaudes)
  return '`' . str_replace('`','``',$name) . '`';
}

function is_text_type(string $type): bool {
  $t = strtolower($type);
  return (str_contains($t,'char') || str_contains($t,'text') || str_contains($t,'json') || str_contains($t,'enum') || str_contains($t,'set'));
}
function is_number_type(string $type): bool {
  $t = strtolower($type);
  return (str_contains($t,'int') || str_contains($t,'decimal') || str_contains($t,'float') || str_contains($t,'double'));
}
function is_date_type(string $type): bool {
  $t = strtolower($type);
  return (str_starts_with($t,'date') && !str_starts_with($t,'datetime'));
}
function is_datetime_type(string $type): bool {
  $t = strtolower($type);
  return (str_contains($t,'datetime') || str_contains($t,'timestamp'));
}
function is_boolish(string $type): bool {
  $t = strtolower($type);
  // bieži tinyint(1) lieto kā bool
  return (preg_match('/^tinyint\s*\(\s*1\s*\)/', $t) === 1);
}

function parse_enum_options(string $type): ?array {
  $t = trim($type);
  if (!str_starts_with(strtolower($t), 'enum(')) return null;
  // enum('a','b','c')
  if (!preg_match('/^enum\s*\((.*)\)\s*$/i', $t, $m)) return null;
  $inside = $m[1];
  // sadala pa ',' ārpus pēdiņām (vienkāršots, bet strādā tipiskam enum)
  $parts = preg_split("/',(?![^']*')/", trim($inside, "'"));
  $out = [];
  foreach ($parts as $p) $out[] = str_replace("''","'", $p);
  return $out;
}

function build_url(array $add): string {
  $q = $_GET;
  foreach ($add as $k=>$v) {
    if ($v === null) unset($q[$k]); else $q[$k] = $v;
  }
  $base = strtok($_SERVER['REQUEST_URI'], '?');
  return $base . (empty($q) ? '' : ('?' . http_build_query($q)));
}

function row_pk_value(array $row, array $pk): string {
  if (!$pk) return '';
  $vals = [];
  foreach ($pk as $c) $vals[] = (string)($row[$c] ?? '');
  return implode('||', $vals);
}

function fetch_row_by_pk(string $table, array $pk, string $pkval): ?array {
  if (!$pk) return null;
  $vals = explode('||', $pkval);
  if (count($vals) !== count($pk)) return null;

  $w = [];
  $bind = [];
  foreach ($pk as $i=>$col) {
    $w[] = qi($col) . " = :p{$i}";
    $bind[":p{$i}"] = $vals[$i];
  }
  $sql = "SELECT * FROM " . qi($table) . " WHERE " . implode(' AND ', $w) . " LIMIT 1";
  $st = pdo()->prepare($sql);
  $st->execute($bind);
  $r = $st->fetch();
  return $r ?: null;
}

function delete_row_by_pk(string $table, array $pk, string $pkval): bool {
  if (!$pk) throw new RuntimeException("Tabulai nav PRIMARY KEY — dzēšana nav droša.");
  $vals = explode('||', $pkval);
  if (count($vals) !== count($pk)) throw new RuntimeException("Nepareizs PK.");

  $w = [];
  $bind = [];
  foreach ($pk as $i=>$col) {
    $w[] = qi($col) . " = :p{$i}";
    $bind[":p{$i}"] = $vals[$i];
  }
  $sql = "DELETE FROM " . qi($table) . " WHERE " . implode(' AND ', $w) . " LIMIT 1";
  $st = pdo()->prepare($sql);
  return $st->execute($bind);
}

function format_for_input(string $type, $val): string {
  if ($val === null) return '';
  $s = (string)$val;
  if (is_datetime_type($type)) {
    // MySQL: YYYY-MM-DD HH:MM:SS -> datetime-local: YYYY-MM-DDTHH:MM
    $s = str_replace(' ', 'T', $s);
    if (strlen($s) >= 16) $s = substr($s, 0, 16);
  }
  return $s;
}

function normalize_from_input(string $type, string $val, bool $nullable) {
  $v = trim($val);
  if ($v === '') return $nullable ? null : '';
  if (is_boolish($type)) return ($v === '1' || strtolower($v)==='true' || strtolower($v)==='on') ? 1 : 0;
  if (is_datetime_type($type)) {
    // datetime-local: YYYY-MM-DDTHH:MM
    return str_replace('T',' ', $v) . (strlen($v) === 16 ? ':00' : '');
  }
  return $v;
}

/* -------- Init / izvēles -------- */

$tables = list_tables();
$dbReal = (string)(pdo()->query("SELECT DATABASE() AS d")->fetch()['d'] ?? $config['db']);

if (!$tables) {
  echo "<h2>DB <code>".h($dbReal)."</code> nav nevienas tabulas.</h2>";
  exit;
}

$table = (string)($_GET['table'] ?? $tables[0]);
if (!in_array($table, $tables, true)) $table = $tables[0];

$cols = table_columns($table);
$colNames = array_map(fn($c)=> (string)$c['Field'], $cols);
$colMetaByName = [];
foreach ($cols as $c) $colMetaByName[(string)$c['Field']] = $c;

$pk = table_primary_key($table);

// ja nav PK, atļaus list/view, bet bloķēs edit/delete (drošības dēļ)
$hasPk = !empty($pk);

// Speciāls gadījums: table1 kolonnai "category" — dropdown no esošajām kategorijām
$specialSelect = [];
if ($table === 'table1' && in_array('category', $colNames, true)) {
  try {
    $opts = distinct_values($table, 'category', 50);
  } catch (Throwable $e) {
    $opts = [];
  }
  if (!$opts) {
    // fallback (ja DB vēl tukša)
    $opts = ['NeNopietnās','NeSaprotamās','Pamācošās','SatRaucošās'];
  }
  $specialSelect['category'] = $opts;
}


$mode = (string)($_GET['mode'] ?? 'list'); // list | new | edit | view
$pkval = (string)($_GET['pk'] ?? '');

$flash = flash_get();

/* -------- Actions -------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = (string)($_POST['action'] ?? '');
  if (!csrf_check($_POST['_csrf'] ?? null)) {
    flash_set("Drošības kļūda (CSRF). Pārlādē lapu.", 'bad');
    header("Location: " . build_url(['mode'=>'list', 'pk'=>null]));
    exit;
  }

  try {
    if ($action === 'delete') {
      if (!$hasPk) throw new RuntimeException("Tabulai nav PRIMARY KEY — dzēšana atslēgta.");
      $pkvalPost = (string)($_POST['pk'] ?? '');
      delete_row_by_pk($table, $pk, $pkvalPost);
      flash_set("Ieraksts dzēsts.", 'ok');
      header("Location: " . build_url(['mode'=>'list','pk'=>null]));
      exit;
    }

    if ($action === 'create') {
      // kolonnas (izlaižam auto_increment)
      $fields = [];
      $place = [];
      $bind = [];
      foreach ($cols as $c) {
        $name = (string)$c['Field'];
        $extra = strtolower((string)$c['Extra']);
        if (str_contains($extra,'auto_increment')) continue;

        $type = (string)$c['Type'];
        $nullable = ((string)$c['Null'] === 'YES');
        $raw = (string)($_POST[$name] ?? '');

        // checkbox booleans: ja nav, tad 0/null
        if (is_boolish($type) && !isset($_POST[$name])) $raw = $nullable ? '' : '0';

        $val = normalize_from_input($type, $raw, $nullable);

        $fields[] = qi($name);
        $ph = ":c_" . $name;
        $place[] = $ph;
        $bind[$ph] = $val;
      }

      $sql = "INSERT INTO " . qi($table) . " (" . implode(',', $fields) . ") VALUES (" . implode(',', $place) . ")";
      $st = pdo()->prepare($sql);
      $st->execute($bind);
      flash_set("Ieraksts pievienots.", 'ok');
      header("Location: " . build_url(['mode'=>'list','pk'=>null]));
      exit;
    }

    if ($action === 'update') {
      if (!$hasPk) throw new RuntimeException("Tabulai nav PRIMARY KEY — labošana atslēgta.");
      $pkvalPost = (string)($_POST['pk'] ?? '');
      $vals = explode('||', $pkvalPost);
      if (count($vals) !== count($pk)) throw new RuntimeException("Nepareizs PK.");

      $sets = [];
      $bind = [];

      foreach ($cols as $c) {
        $name = (string)$c['Field'];
        // neļaujam mainīt PK laukus (drošāk)
        if (in_array($name, $pk, true)) continue;

        $type = (string)$c['Type'];
        $nullable = ((string)$c['Null'] === 'YES');
        $extra = strtolower((string)$c['Extra']);

        // ja auto_increment (nepk gadījumos), nelabojam
        if (str_contains($extra,'auto_increment')) continue;

        $raw = (string)($_POST[$name] ?? '');
        if (is_boolish($type) && !isset($_POST[$name])) $raw = $nullable ? '' : '0';
        $val = normalize_from_input($type, $raw, $nullable);

        $ph = ":u_" . $name;
        $sets[] = qi($name) . " = $ph";
        $bind[$ph] = $val;
      }

      $w = [];
      foreach ($pk as $i=>$col) {
        $w[] = qi($col) . " = :p{$i}";
        $bind[":p{$i}"] = $vals[$i];
      }

      $sql = "UPDATE " . qi($table) . " SET " . implode(', ', $sets) . " WHERE " . implode(' AND ', $w) . " LIMIT 1";
      $st = pdo()->prepare($sql);
      $st->execute($bind);
      flash_set("Ieraksts saglabāts.", 'ok');
      header("Location: " . build_url(['mode'=>'list','pk'=>null]));
      exit;
    }
  } catch (Throwable $e) {
    flash_set("Kļūda: " . $e->getMessage(), 'bad');
    header("Location: " . build_url([]));
    exit;
  }
}

/* -------- List / Search -------- */

$pageSize = (int)$config['page_size'];
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $pageSize;

$q = trim((string)($_GET['q'] ?? ''));
$where = [];
$bind = [];

if ($q !== '') {
  $ors = [];
  $isNumeric = preg_match('/^\s*-?\d+(\.\d+)?\s*$/', $q) === 1;

  foreach ($cols as $c) {
    $name = (string)$c['Field'];
    $type = (string)$c['Type'];

    if (is_text_type($type)) {
      $ph = ":q_" . $name;
      $ors[] = qi($name) . " LIKE $ph";
      $bind[$ph] = "%$q%";
    } elseif ($isNumeric && is_number_type($type)) {
      $ph = ":n_" . $name;
      $ors[] = qi($name) . " = $ph";
      $bind[$ph] = $q;
    }
  }

  if ($ors) $where[] = "(" . implode(" OR ", $ors) . ")";
}

$whereSql = $where ? ("WHERE " . implode(" AND ", $where)) : "";

$orderBy = $hasPk ? (qi($pk[0]) . " DESC") : (qi($colNames[0]) . " DESC");

$countSql = "SELECT COUNT(*) AS c FROM " . qi($table) . " $whereSql";
$stc = pdo()->prepare($countSql);
$stc->execute($bind);
$total = (int)($stc->fetch()['c'] ?? 0);
$pages = max(1, (int)ceil($total / $pageSize));

$listSql = "SELECT * FROM " . qi($table) . " $whereSql ORDER BY $orderBy LIMIT :lim OFFSET :off";
$st = pdo()->prepare($listSql);
foreach ($bind as $k=>$v) $st->bindValue($k, $v);
$st->bindValue(':lim', $pageSize, PDO::PARAM_INT);
$st->bindValue(':off', $offset, PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

/* -------- View/Edit data -------- */

$editing = null;
if (($mode === 'view' || $mode === 'edit') && $pkval !== '' && $hasPk) {
  $editing = fetch_row_by_pk($table, $pk, $pkval);
  if (!$editing) {
    $mode = 'list';
    flash_set("Ieraksts nav atrasts.", 'bad');
    $flash = flash_get();
  }
}
?><!doctype html>
<html lang="lv">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>DB Admin — CRUD v3</title>
  <style>
    :root{
      --bg1:#f7f2ff; --bg2:#fff6f1; --ink:#141824; --mut:#5a6073;
      --card:#ffffffcc; --line:#e7e2ff; --accent:#7c4dff; --accent2:#ff4db2;
      --ok:#1a7f37; --bad:#b42318;
      --r:20px;
      --shadow: 0 18px 60px rgba(18, 10, 46, .12);
    }
    *{box-sizing:border-box}
    body{
      margin:0; color:var(--ink);
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial;
      background:
        radial-gradient(1100px 700px at 15% 20%, rgba(124,77,255,.18), transparent 60%),
        radial-gradient(900px 600px at 80% 15%, rgba(255,77,178,.16), transparent 55%),
        linear-gradient(140deg, var(--bg2), var(--bg1));
      min-height:100vh;
    }
    header{
      position:sticky; top:0; z-index:10;
      backdrop-filter: blur(10px);
      background: rgba(255,255,255,.62);
      border-bottom:1px solid rgba(0,0,0,.06);
    }
    .wrap{ width:min(1300px, 94vw); margin:0 auto; padding:14px 0; }
    .top{ display:flex; align-items:center; justify-content:space-between; gap:14px; flex-wrap:wrap; }
    .brand{ display:flex; align-items:center; gap:12px; }
    .logo{
      width:44px; height:44px; border-radius:14px;
      background: radial-gradient(circle at 25% 25%, #fff, rgba(255,255,255,.2) 55%),
                  linear-gradient(135deg, var(--accent), var(--accent2));
      box-shadow: 0 10px 26px rgba(124,77,255,.26);
      position:relative;
    }
    .logo:after{ content:"✦"; position:absolute; inset:0; display:grid; place-items:center; color:#fff; font-size: 20px; text-shadow:0 2px 10px rgba(0,0,0,.25); }
    h1{ margin:0; font-size: clamp(18px, 1.4vw + 1vh, 26px); letter-spacing:.2px; }
    .mut{color:var(--mut); font-size: 13px; line-height:1.35;}
    code{ background: rgba(0,0,0,.06); padding:2px 6px; border-radius:8px; }
    .actions{ display:flex; gap:10px; align-items:center; flex-wrap:wrap; }
    .btn{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      gap:8px;
      line-height: 1;
      white-space: nowrap;
      appearance:none; border:0; cursor:pointer; text-decoration:none;
      padding: 10px 14px; border-radius: 999px;
      background: #fff; color: var(--ink);
      border:1px solid rgba(0,0,0,.08);
      box-shadow: 0 10px 26px rgba(0,0,0,.06);
      font-weight: 800; font-size: 14px;
    }
    .btn.sm{ padding:6px 10px; font-size: 13px; }
    .row-actions{ display:flex; flex-direction:column; gap:8px; align-items:stretch; }
    .row-actions form{ margin:0; }
    .row-actions .btn{ width:100%; }
    .btn.primary{ background: linear-gradient(135deg, var(--accent), var(--accent2)); color:#fff; border:0; }
    .btn.danger{ background:#fff; border:1px solid rgba(180,35,24,.35); color: var(--bad); }
    main .wrap{ padding: 18px 0 34px; }
    .flash{ border-radius: 16px; padding: 12px 14px; margin: 14px 0; border: 1px solid rgba(0,0,0,.06); background: rgba(255,255,255,.75); box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    .flash.ok{ border-color: rgba(26,127,55,.25); }
    .flash.bad{ border-color: rgba(180,35,24,.25); }
    .grid{ display:grid; gap:14px; grid-template-columns: 1.35fr .65fr; align-items:start; }
    @media (max-width: 1020px){ .grid{ grid-template-columns: 1fr; } }
    .panel{ background: var(--card); border: 1px solid rgba(0,0,0,.07); border-radius: var(--r); box-shadow: var(--shadow); padding: 14px; }
    .panel h2{ margin:0 0 10px; font-size: 18px; }
    form.search{ display:flex; gap:10px; flex-wrap:wrap; align-items:end; margin: 8px 0 12px; }
    label{ display:block; font-weight:800; font-size: 12px; color: var(--mut); margin: 0 0 6px; }
    .field{ flex: 1 1 180px; }
    input, select, textarea{
      width:100%;
      border-radius: 14px;
      border: 1px solid rgba(0,0,0,.12);
      background: rgba(255,255,255,.85);
      padding: 10px 12px;
      outline: none;
      font-size: 14px;
      color: var(--ink);
    }
    textarea{ min-height: 120px; resize: vertical; }
    .tablewrap{ overflow:auto; border-radius: 16px; border:1px solid rgba(0,0,0,.08); background: rgba(255,255,255,.75); }
    table{ width:100%; border-collapse: collapse; min-width: 760px; }
    th, td{ padding: 10px 10px; border-bottom:1px solid rgba(0,0,0,.06); vertical-align: top; }
    th{ text-align:left; font-size: 12px; color: var(--mut); position: sticky; top:0; background: rgba(255,255,255,.92); }
    td{ font-size: 13px; }
    .mono{ font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 12px; color: var(--mut); }
    .pager{ display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-top: 12px; }
    .small{ font-size: 12px; color: var(--mut); }
    .formgrid{ display:grid; gap:10px; grid-template-columns: 1fr 1fr; }
    @media (max-width: 740px){ .formgrid{ grid-template-columns: 1fr; } }
    .full{ grid-column: 1 / -1; }
    .hint{ font-size: 12px; color: var(--mut); margin-top: 6px; }
    .kbd{ font-weight:900; background:rgba(0,0,0,.06); padding:2px 6px; border-radius:8px; }
  </style>
</head>
<body>

<header>
  <div class="wrap">
    <div class="top">
      <div class="brand">
        <div class="logo" aria-hidden="true"></div>
        <div>
          <h1>DB Admin — CRUD</h1>
          <div class="mut">DB: <code><?=h($dbReal)?></code> · Tabula: <code><?=h($table)?></code></div>
        </div>
      </div>

      <div class="actions">
        <a class="btn" href="<?=h(build_url(['mode'=>'list','pk'=>null,'page'=>1]))?>">Saraksts</a>
        <a class="btn primary" href="<?=h(build_url(['mode'=>'new','pk'=>null]))?>">+ Jauns ieraksts</a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div>
    <?php endif; ?>
  </div>
</header>

<main>
  <div class="wrap">
    <div class="grid">

      <section class="panel">
        <h2>Saraksts</h2>

        <form class="search" method="get" action="<?=h($_SERVER['PHP_SELF'])?>">
          <div class="field" style="max-width:320px">
            <label>Tabula</label>
            <select name="table">
              <?php foreach ($tables as $t): ?>
                <option value="<?=h($t)?>" <?=($table===$t?'selected':'')?>><?=h($t)?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Meklēt (darbojas pa tekstlaukiem)</label>
            <input name="q" value="<?=h($q)?>" placeholder="piem. ‘zaķis’ vai ‘123’…" />
            <div class="hint">Padoms: ja tabulā nav tekstlauku, meklēšana var nebūt jēdzīga.</div>
          </div>
          <div class="field" style="flex:0 0 auto">
            <button class="btn" type="submit">Meklēt</button>
          </div>
        </form>

        <div class="mut" style="margin-bottom:10px">
          Kolonnas: <span class="mono"><?=h(implode(', ', $colNames))?></span><br>
          PK: <span class="mono"><?=h($hasPk ? implode(', ', $pk) : '— nav (edit/delete bloķēts)')?></span>
        </div>

        <div class="tablewrap">
          <table>
            <thead>
              <tr>
                <th style="width:170px">Darbības</th>
                <?php foreach ($colNames as $cn): ?>
                  <th><?=h($cn)?></th>
                <?php endforeach; ?>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($rows as $r): ?>
                <?php $p = $hasPk ? row_pk_value($r, $pk) : ''; ?>
                <tr>
                  <td>
                    <?php if ($hasPk): ?>
                      <div class="row-actions">
                        <a class="btn sm" href="<?=h(build_url(['mode'=>'view','pk'=>$p]))?>">Skatīt</a>
                        <a class="btn sm" href="<?=h(build_url(['mode'=>'edit','pk'=>$p]))?>">Labot</a>
                        <form method="post" action="<?=h($_SERVER['PHP_SELF'].'?'.http_build_query(['table'=>$table,'mode'=>'list']))?>" onsubmit="return confirm('Dzēst šo rindu?');">
                          <input type="hidden" name="action" value="delete">
                          <input type="hidden" name="table" value="<?=h($table)?>">
                          <input type="hidden" name="pk" value="<?=h($p)?>">
                          <input type="hidden" name="_csrf" value="<?=h(csrf_token())?>">
                          <button class="btn danger sm" type="submit">Dzēst</button>
                        </form>
                      </div>
                    <?php else: ?>
                      <span class="mono">nav PK</span>
                    <?php endif; ?>
                  </td>

                  <?php foreach ($colNames as $cn): ?>
                    <?php
                      $v = $r[$cn] ?? null;
                      $t = (string)($colMetaByName[$cn]['Type'] ?? '');
                      $out = '';
                      if ($v === null) $out = 'NULL';
                      else {
                        $s = (string)$v;
                        if (is_text_type($t) && mb_strlen($s) > 120) $s = mb_substr($s, 0, 120) . '…';
                        $out = $s;
                      }
                    ?>
                    <td><?=h($out)?></td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>

              <?php if (!$rows): ?>
                <tr><td colspan="<?=h((string)(count($colNames)+1))?>" class="mut">Nav rezultātu.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="pager">
          <div class="small">Kopā: <b><?=h((string)$total)?></b> · lapa <b><?=h((string)$page)?></b>/<?=h((string)$pages)?></div>
          <div class="actions">
            <a class="btn" href="<?=h(build_url(['page'=>max(1, $page-1), 'mode'=>'list','pk'=>null]))?>">← Iepr.</a>
            <a class="btn" href="<?=h(build_url(['page'=>min($pages, $page+1), 'mode'=>'list','pk'=>null]))?>">Nāk. →</a>
          </div>
        </div>
      </section>

      <aside class="panel">
        <?php if ($mode === 'new'): ?>
          <h2>Jauns ieraksts</h2>
          <form method="post" action="<?=h($_SERVER['PHP_SELF'].'?'.http_build_query(['table'=>$table,'mode'=>'list']))?>">
            <input type="hidden" name="action" value="create">
            <input type="hidden" name="_csrf" value="<?=h(csrf_token())?>">
            <div class="formgrid">
              <?php foreach ($cols as $c): ?>
                <?php
                  $name = (string)$c['Field'];
                  $type = (string)$c['Type'];
                  $nullable = ((string)$c['Null'] === 'YES');
                  $extra = strtolower((string)$c['Extra']);
                  if (str_contains($extra,'auto_increment')) continue; // create laikā lai DB pati ieliek
                  $isLong = is_text_type($type) && (str_contains(strtolower($type),'text') || str_contains(strtolower($type),'json') || preg_match('/varchar\((\d+)\)/i',$type,$m) && (int)$m[1] > 200);
                  $enum = parse_enum_options($type);
                  $full = $isLong ? 'full' : '';
                ?>
                <div class="<?=h($full)?>">
                  <label><?=h($name)?> <span class="mono">(<?=h($type)?><?= $nullable ? ', NULL' : '' ?>)</span></label>

                  <?php if (isset($specialSelect[$name])): ?>
                    <select name="<?=h($name)?>" <?=($nullable ? '' : 'required')?> >
                      <option value="">— izvēlies —</option>
                      <?php foreach ($specialSelect[$name] as $opt): ?>
                        <option value="<?=h((string)$opt)?>"><?=h((string)$opt)?></option>
                      <?php endforeach; ?>
                    </select>

                  <?php elseif (isset($specialSelect[$name])): ?>
                      <select name="<?=h($name)?>" <?=($nullable ? '' : 'required')?> >
                        <option value="">— izvēlies —</option>
                        <?php foreach ($specialSelect[$name] as $opt): ?>
                          <option value="<?=h((string)$opt)?>" <?=((string)$val === (string)$opt ? 'selected' : '')?>><?=h((string)$opt)?></option>
                        <?php endforeach; ?>
                      </select>

                    <?php elseif ($enum): ?>
                    <select name="<?=h($name)?>">
                      <option value="">—</option>
                      <?php foreach ($enum as $opt): ?>
                        <option value="<?=h($opt)?>"><?=h($opt)?></option>
                      <?php endforeach; ?>
                    </select>

                  <?php elseif (is_boolish($type)): ?>
                    <label style="display:flex;align-items:center;gap:10px;font-weight:800">
                      <input style="width:auto" type="checkbox" name="<?=h($name)?>" value="1">
                      <span><?=h($name)?> = 1</span>
                    </label>

                  <?php elseif ($isLong): ?>
                    <textarea name="<?=h($name)?>" placeholder="<?=h($nullable ? '(var būt tukšs)' : '')?>"></textarea>

                  <?php else: ?>
                    <?php
                      $inputType = 'text';
                      $step = '';
                      if (is_number_type($type)) { $inputType = 'number'; $step = ' step="any"'; }
                      else if (is_date_type($type)) { $inputType = 'date'; }
                      else if (is_datetime_type($type)) { $inputType = 'datetime-local'; }
                    ?>
                    <input type="<?=$inputType?>"<?=$step?> name="<?=h($name)?>" placeholder="<?=h($nullable ? '(var būt tukšs)' : '')?>">
                  <?php endif; ?>

                </div>
              <?php endforeach; ?>
            </div>

            <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap">
              <button class="btn primary" type="submit">Saglabāt</button>
              <a class="btn" href="<?=h(build_url(['mode'=>'list','pk'=>null]))?>">Atcelt</a>
            </div>
          </form>

        <?php elseif ($mode === 'edit' && $editing): ?>
          <h2>Labot</h2>
          <?php if (!$hasPk): ?>
            <div class="mut">Šai tabulai nav PRIMARY KEY, tāpēc labošana ir atslēgta.</div>
          <?php else: ?>
            <form method="post" action="<?=h($_SERVER['PHP_SELF'].'?'.http_build_query(['table'=>$table,'mode'=>'list']))?>">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="pk" value="<?=h($pkval)?>">
              <input type="hidden" name="_csrf" value="<?=h(csrf_token())?>">

              <div class="mut" style="margin-bottom:10px">
                PK: <span class="mono"><?=h(implode(', ', $pk))?></span><br>
                Vērtība: <span class="mono"><?=h($pkval)?></span>
              </div>

              <div class="formgrid">
                <?php foreach ($cols as $c): ?>
                  <?php
                    $name = (string)$c['Field'];
                    $type = (string)$c['Type'];
                    $nullable = ((string)$c['Null'] === 'YES');
                    $extra = strtolower((string)$c['Extra']);

                    $isPkField = in_array($name, $pk, true);
                    $isLong = is_text_type($type) && (str_contains(strtolower($type),'text') || str_contains(strtolower($type),'json') || preg_match('/varchar\((\d+)\)/i',$type,$m) && (int)$m[1] > 200);
                    $enum = parse_enum_options($type);
                    $full = $isLong ? 'full' : '';
                    $val = $editing[$name] ?? null;
                    $valStr = format_for_input($type, $val);
                  ?>
                  <div class="<?=h($full)?>">
                    <label><?=h($name)?> <span class="mono">(<?=h($type)?><?= $nullable ? ', NULL' : '' ?><?= $isPkField ? ', PK (read-only)' : '' ?>)</span></label>

                    <?php if ($isPkField): ?>
                      <input type="text" value="<?=h((string)$valStr)?>" disabled>
                      <div class="hint">PK laukus šeit nemaina (drošāk).</div>

                    <?php elseif (isset($specialSelect[$name])): ?>
                      <select name="<?=h($name)?>" <?=($nullable ? '' : 'required')?> >
                        <option value="">— izvēlies —</option>
                        <?php foreach ($specialSelect[$name] as $opt): ?>
                          <option value="<?=h((string)$opt)?>" <?=((string)$val === (string)$opt ? 'selected' : '')?>><?=h((string)$opt)?></option>
                        <?php endforeach; ?>
                      </select>

                    <?php elseif ($enum): ?>
                      <select name="<?=h($name)?>">
                        <option value="">—</option>
                        <?php foreach ($enum as $opt): ?>
                          <option value="<?=h($opt)?>" <?=((string)$val === (string)$opt ? 'selected' : '')?>><?=h($opt)?></option>
                        <?php endforeach; ?>
                      </select>

                    <?php elseif (is_boolish($type)): ?>
                      <label style="display:flex;align-items:center;gap:10px;font-weight:800">
                        <input style="width:auto" type="checkbox" name="<?=h($name)?>" value="1" <?=((string)$val === '1' ? 'checked' : '')?>>
                        <span><?=h($name)?> = 1</span>
                      </label>

                    <?php elseif ($isLong): ?>
                      <textarea name="<?=h($name)?>"><?=h((string)($val ?? ''))?></textarea>

                    <?php else: ?>
                      <?php
                        $inputType = 'text';
                        $step = '';
                        if (is_number_type($type)) { $inputType = 'number'; $step = ' step="any"'; }
                        else if (is_date_type($type)) { $inputType = 'date'; }
                        else if (is_datetime_type($type)) { $inputType = 'datetime-local'; }
                      ?>
                      <input type="<?=$inputType?>"<?=$step?> name="<?=h($name)?>" value="<?=h((string)$valStr)?>">
                    <?php endif; ?>

                  </div>
                <?php endforeach; ?>
              </div>

              <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap">
                <button class="btn primary" type="submit">Saglabāt</button>
                <a class="btn" href="<?=h(build_url(['mode'=>'list','pk'=>null]))?>">Atcelt</a>
              </div>
            </form>
          <?php endif; ?>

        <?php elseif ($mode === 'view' && $editing): ?>
          <h2>Skatīt</h2>
          <div class="mut" style="margin-bottom:10px">
            PK: <span class="mono"><?=h($hasPk ? implode(', ', $pk) : '— nav')?></span><br>
            Vērtība: <span class="mono"><?=h($pkval)?></span>
          </div>

          <div class="tablewrap" style="min-width:0">
            <table style="min-width:0">
              <thead><tr><th>Kolonna</th><th>Vērtība</th></tr></thead>
              <tbody>
                <?php foreach ($colNames as $cn): ?>
                  <tr>
                    <td class="mono"><?=h($cn)?></td>
                    <td style="white-space:pre-wrap"><?=h((string)($editing[$cn] ?? 'NULL'))?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <div style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap">
            <?php if ($hasPk): ?>
              <a class="btn primary" href="<?=h(build_url(['mode'=>'edit']))?>">Labot</a>
            <?php endif; ?>
            <a class="btn" href="<?=h(build_url(['mode'=>'list','pk'=>null]))?>">Atpakaļ</a>
          </div>

        <?php else: ?>
          <h2>Info</h2>
          <div class="mut" style="line-height:1.5">
            <p>Šis ir universāls CRUD visām tabulām šajā DB. Izvēlies tabulu augšā.</p>
            <p><span class="kbd">Meklēšana</span> strādā pa tekstlaukiem (<code>varchar/text</code> u.c.). Ja ievadi skaitli, mēģina arī skaitliskās kolonnas.</p>
            <p>Ja tabulai nav <code>PRIMARY KEY</code>, labošana/dzēšana ir atslēgta (drošības dēļ).</p>
          </div>
        <?php endif; ?>
      </aside>

    </div>
  </div>
</main>

</body>
</html>
