<?php
declare(strict_types=1);
require_once __DIR__.'/app/store.php';
header('Cache-Control: no-cache');
$page=$_GET['page'] ?? 'index';
if ($page === 'rubrika-no-arhiva') {
    header('Location: '.TALES_SLUG.'.html', true, 301);
    exit;
}
$alternative=$page==='index2';
$home=$alternative || in_array($page,['index','sakums'],true);
$homeLink='index.php';
// Limit the wait if MariaDB accepts TCP connections but cannot finish its handshake.
ini_set('mysqlnd.net_read_timeout', '2');
try {
    $settings=run('SELECT * FROM homepage WHERE id=1')->fetch();
} catch (PDOException $e) {
    header('Cache-Control: no-store');
    $snapshot = is_string($page) && preg_match('/^[a-z0-9-]+$/D',$page)
        ? __DIR__.'/'.$page.'.html' : null;
    if ($snapshot && is_file($snapshot)) {
        header('X-Pastavet-View: static');
        readfile($snapshot);
    } else {
        http_response_code(503);
        echo 'Datubāze pašlaik nav pieejama. Lūdzu, mēģiniet vēlreiz vēlāk.';
    }
    exit;
}
$categories=array_column(run('SELECT * FROM categories ORDER BY id')->fetchAll(),null,'id');
$bySlug=array_column($categories,null,'slug');
$category=is_string($page) ? ($bySlug[$page] ?? null) : null;
$story=is_string($page) ? run('SELECT * FROM stories WHERE slug=?',[$page])->fetch() : null;
if (is_string($page) && preg_match('/^pasaka-([1-9][0-9]*)$/D', $page, $match)) {
    $story = run('SELECT text AS title, content AS body, time AS published, author, category, category1
                  FROM pasakas WHERE ID=?', [$match[1]])->fetch();
    if ($story) {
        $story['slug'] = $page;
        $story['category_id'] = $bySlug[TALES_SLUG]['id'];
        $story['original_html'] = null;
        $meta = array_filter([lvDate($story['published']), $story['author'], $story['category'], $story['category1']]);
        $story['extras'] = json_encode(['sidebar'=>'<div class="meta">'.h(implode(' · ', $meta)).'</div>']);
    }
}
$title=$category['name'] ?? $story['title'] ?? match($page) {
    'lasamviela'=>'Lasāmviela','pa-menesiem'=>'Pa mēnešiem',default=>'Lapa nav atrasta'
};
if (!$home && !$category && !$story && !in_array($page,['lasamviela','pa-menesiem'],true)) http_response_code(404);
function stylesheetUrl(string $file): string {
    $path = 'assets/css/'.$file;
    $version = substr(hash_file('sha256', __DIR__.'/'.$path), 0, 12);
    return h($path.'?v='.$version);
}

function linkRow(array $r, string $field): string {
    return '<a '.($field==='name' ? 'class="rubrikas-saite" ' : '').'href="'.urlOf($r).'">'.h($r[$field]).'</a>';
}
function lvDate(string $date,bool $year=true): string {
    $months=explode(' ','janvāris februāris marts aprīlis maijs jūnijs jūlijs augusts septembris oktobris novembris decembris');
    $t=strtotime($date);
    return ($year ? date('Y',$t).'. gada ' : '').date('j',$t).'. '.$months[(int)date('n',$t)-1];
}
function listing(array $rows, bool $showCategories = false): void {
    if (!$rows) { echo '<p>Šajā rubrikā vēl nav tekstu.</p>'; return; }
    echo '<ul>';
    foreach ($rows as $r) {
        $date = '<time datetime="'.h($r['published']).'">'.lvDate($r['published']).'</time>';
        $categories = $showCategories ? array_filter([$r['category'], $r['category1']]) : [];
        $details = $categories
            ? '<div class="meta">'.$date.'<span>'.h(implode(' · ', $categories)).'</span></div>'
            : $date;
        echo '<li>'.linkRow($r,'title').' '.$details.'</li>';
    }
    echo '</ul>';
}
?>
<!doctype html><html lang="lv"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $home?'':h($title).' · ' ?><?=h($settings['phrase'])?> · <?=h($settings['headline'])?></title>
<link rel="stylesheet" href="<?=stylesheetUrl('kopigs.css')?>"><link rel="stylesheet" href="<?=stylesheetUrl('zurnals.css')?>"><?php if($alternative): ?><link rel="stylesheet" href="<?=stylesheetUrl('index2.css')?>"><?php endif ?><script src="assets/js/app.js" defer></script></head>
<body class="zurnals<?=$alternative?' nakts':''?>"><a class="skip" href="#saturs">Pāriet uz saturu</a>
<header class="press-head wrap <?=$home?'':'compact'?>"><div class="press-line"><span><?=h($settings['phrase'])?></span><nav aria-label="Galvenā izvēlne"><a href="lasamviela.html" target="_blank" rel="noopener">Lasāmviela</a><a href="pa-menesiem.html">Pa mēnešiem</a><a href="<?=h($homeLink)?>">Sākumlapa</a></nav></div>
<div class="masthead <?=$home?'masthead-intro':''?>"><a class="wordmark" href="<?=h($homeLink)?>"><?=h($settings['headline'])?></a><?php if($home): ?><p><?=nl2br(h($settings['subtitle']),false)?></p><?php endif ?></div></header>
<?php if ($home):
$selected=run('SELECT * FROM stories WHERE featured=1 ORDER BY position,published DESC,id DESC')->fetchAll();
$front=[];
$selection=[];
foreach ($selected as $item) {
    $position=(int)$item['position'];
    if ($position===1 || $position===2) $front[$position-1]=$item;
    else $selection[]=$item;
}
?>
<main id="saturs" class="wrap"><div class="press-front" id="izlase">
<?php foreach($front as $i=>$r):
$x=json_decode($r['extras'],true);
$c=$bySlug[$x['label']??''] ?? $categories[$r['category_id']];
$heading=$i===0?'h1':'h2'; ?>
<article class="<?=$i===0?'press-lead':'press-revival'?>"><p class="section-tag"><?=linkRow($c,'name')?></p>
<?=$i===1?($x['art']??''):''?>
<<?=$heading?>><?=linkRow($r,'title')?></<?=$heading?>>
<?php if(!empty($x['deck'])): ?><p class="press-deck"><?=h($x['deck'])?></p><?php endif ?>
<p class="<?=$i===0?'press-excerpt':''?>"><?=h(($x['teaser']??'') ?: mb_substr($r['body'],0,140))?></p>
<?=($x['meta']??'') ?: '<div class="meta">'.lvDate($r['published']).'</div>'?>
<a class="press-link" href="<?=urlOf($r)?>"><?=h(($x['cta']??'') ?: 'Lasīt tekstu')?></a></article>
<?php endforeach ?>
<article class="press-slip"><p class="section-tag"><?php if(isset($bySlug['rubrika-isa-piezime'])) echo linkRow($bySlug['rubrika-isa-piezime'],'name'); else echo 'Citāts'; ?></p>
<figure data-random-quote><blockquote></blockquote><figcaption></figcaption></figure></article></div>
<?php if($selection): ?><section class="press-more" aria-labelledby="vel"><h2 id="vel">Aktuālā izlase</h2><div>
<?php foreach($selection as $r): $x=json_decode($r['extras'],true); ?>
<article><p class="kicker"><?=linkRow($categories[$r['category_id']],'name')?></p><h3><?=linkRow($r,'title')?></h3><p><?=h(($x['teaser']??'') ?: mb_substr($r['body'],0,140))?></p><time datetime="<?=h($r['published'])?>"><?=lvDate($r['published'],false)?></time></article>
<?php endforeach ?></div></section><?php endif ?></main>
<?php elseif($story): $x=json_decode($story['extras'],true); ?>
<main id="saturs" class="wrap reading"><article><div class="press-reading-title"><a class="back" href="<?=h($homeLink)?>">Sākumlapa</a><p class="section-tag"><?=linkRow($categories[$story['category_id']],'name')?></p><h1><?=h($title)?></h1></div>
<div class="press-reading"><aside class="press-margin"><?=$x['sidebar']??'<div class="meta">'.lvDate($story['published']).'</div>'?></aside><div class="reading-main"><div class="prose" data-raksts="<?=h($story['slug'])?>">
<?php if($story['original_html']!==null) echo $story['original_html']; else foreach(preg_split('/\R\s*\R/u',$story['body']) as $para) echo '<p>'.nl2br(h($para)).'</p>'; ?>
</div><?=$x['after']??''?><nav class="after-links" aria-label="Pēc raksta"><a href="<?=h($homeLink)?>">Atgriezties sākumlapā</a>
<?php $next=run('SELECT * FROM stories WHERE slug=?',[$x['next']??''])->fetch(); if($next): ?><a href="<?=urlOf($next)?>"><small>Nākamais teksts</small><?=h($next['title'])?></a><?php endif ?></nav></div></div></article></main>
<?php else: ?><main id="saturs" class="wrap katalogs<?=$category ? ' topic-catalog' : ''?>"><?php if($category): ?><a class="back" href="lasamviela.html">Visa lasāmviela</a><?php endif ?><?php if($page!=='pa-menesiem'): ?><h1><?=h($title)?></h1><?php endif ?>
<?php if($category): listing(categoryItems($category), $category['slug'] === TALES_SLUG);
elseif($page==='lasamviela'): ?>
<section id="temas"><h2>Pa tēmām</h2><div class="temas">
<?php $previewLimit = 5; ?>
<?php foreach ($categories as $c): $items = categoryItems($c); ?>
    <section>
        <h3><?=linkRow($c,'name')?></h3>
        <?php listing(array_slice($items, 0, $previewLimit)); ?>
        <?php if (count($items) > $previewLimit): ?>
            <p><a href="<?=urlOf($c)?>" aria-label="Lasīt vairāk par tēmu <?=h($c['name'])?>">Lasīt vairāk</a></p>
        <?php endif ?>
    </section>
<?php endforeach ?>
</div></section>
<?php elseif($page==='pa-menesiem'):
$groups=[];
foreach(run('SELECT * FROM stories ORDER BY published DESC,id DESC') as $r) $groups[substr($r['published'],0,7)][]=$r;
$years=array_unique(array_map(fn($ym)=>substr($ym,0,4),array_keys($groups)));
$monthLabel=fn($ym)=>mb_convert_case(substr(lvDate($ym.'-01',false),3),MB_CASE_TITLE,'UTF-8').(count($years)>1?' '.substr($ym,0,4):'');
$anchor=fn($ym)=>'menesis-'.(substr($ym,0,4)==='2026'?substr($ym,5):$ym);
?>
<section id="arhivs" class="archive press-archive" aria-labelledby="arhiva-nosaukums"><div class="archive-head"><p class="kicker">Rakstu arhīvs<?=count($years)===1?' · '.reset($years):''?></p><h1 id="arhiva-nosaukums">Pa mēnešiem</h1></div>
<nav class="month-jump" aria-label="Izvēlies arhīva mēnesi"><?php foreach($groups as $ym=>$rows): ?><a href="#<?=$anchor($ym)?>"><?=h($monthLabel($ym))?></a><?php endforeach ?></nav>
<div class="press-months"><?php foreach($groups as $ym=>$rows): ?><section id="<?=$anchor($ym)?>"><h3><?=h($monthLabel($ym))?></h3><ul class="month-items">
<?php foreach($rows as $r): $details=json_decode($r['extras'],true); ?><li><a href="<?=urlOf($r)?>"><time datetime="<?=h($r['published'])?>"><?=(int)substr($r['published'],8)?>.</time><span><?=h($r['title'])?></span><small><?=h($details['archive_type']??$categories[$r['category_id']]['name'])?></small></a></li><?php endforeach ?>
</ul></section><?php endforeach ?></div></section><?php endif ?></main><?php endif ?>
<footer class="site-foot wrap"><a class="foot-home" href="<?=h($homeLink)?>"><?=h($settings['headline'])?><span aria-hidden="true">.</span></a><span><?=h($settings['phrase'])?></span><a href="<?=h($homeLink)?>">Sākumlapa</a></footer></body></html>

