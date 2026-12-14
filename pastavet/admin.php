<?php
declare(strict_types=1);
require __DIR__.'/app/store.php';
ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
set_exception_handler(static function (Throwable $error): void {
    error_log('Pastavet admin: '.get_class($error).' '.$error->getCode());
    http_response_code(503);
    echo '<p role="alert">Satura pārvaldība pašlaik nav pieejama. Lūdzu, mēģiniet vēlreiz vēlāk.</p>';
});
session_name('pastavet_admin');
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['path'=>dirname($_SERVER['SCRIPT_NAME']).'/','httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Strict']);
session_start();
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; form-action 'self'");
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$keyFile=__DIR__.'/app/admin-hash.php';
$key=is_file($keyFile) ? require $keyFile : '';
$authenticated=$key!=='' && hash_equals(hash('sha256',$key),$_SESSION['auth']??'');
function csrf(): string {return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function go(): never {header('Location: admin.php',true,303);exit;}
function field(string $name,int $max=1000000): string {
    $s=$_POST[$name]??null;
    if(!is_string($s) || trim($s)==='' || mb_strlen($s)>$max) throw new DomainException('Pārbaudiet ievadīto lauku vērtības.');
    return trim(str_replace("\r\n","\n",$s));
}
const TALE_CATEGORIES = ['Pamācošās', 'Nenopietnas', 'Sat[R]aucošās', 'Nesaprotamas'];

function saveTale(int $id, bool $delete): void {
    if (($id || $delete) && !run('SELECT ID FROM pasakas WHERE ID=? FOR UPDATE', [$id])->fetch()) {
        throw new DomainException('Pasaka nav atrasta.');
    }
    if ($delete) {
        run('DELETE FROM pasakas WHERE ID=?', [$id]);
    } else {
        $title = field('text', 255);
        $body = field('content', 65535);
        $date = field('time', 10);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1000-01-01') {
            throw new DomainException('Norādiet derīgu datumu.');
        }
        $values = [$title, $body, $date];
        foreach (['author'=>64, 'category'=>20, 'category1'=>255, 'link'=>99] as $name=>$limit) {
            $value = $_POST[$name] ?? '';
            if (in_array($name, ['category','category1'], true) && $value !== '' && !in_array($value, TALE_CATEGORIES, true)) {
                throw new DomainException('Izvēlieties kategoriju no saraksta.');
            }
            $values[$name] = $value === '' ? '' : field($name, $limit);
        }
        if (strlen($body)>65535 || strlen($values['category1'])>255) {
            throw new DomainException('Pasakas teksts vai papildu kategorija ir pārāk gara.');
        }
        $values = array_values($values);
        if ($id) {
            $values[] = $id;
            run('UPDATE pasakas SET text=?,content=?,time=?,author=?,category=?,category1=?,link=? WHERE ID=?', $values);
        } else {
            run('INSERT INTO pasakas(text,content,time,author,category,category1,link) VALUES (?,?,?,?,?,?,?)', $values);
        }
    }
}
function options(array $cats,int $selected=0,int $exclude=0): void {
    foreach($cats as $c) if($c['id']!=$exclude)
        echo '<option value="'.(int)$c['id'].'" '.($c['id']==$selected?'selected':'').'>'.h($c['name']).'</option>';
}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {http_response_code(403);exit('Nederīgs drošības kods.');}
    $action=$_POST['action']??'';
    try {
        if($action==='login'){
            if(!$key || !is_string($_POST['password']??null) || !password_verify($_POST['password'],$key)) {
                usleep(450000); throw new DomainException('Nepareiza administratora parole.');
            }
            session_regenerate_id(true);
            $_SESSION=['auth'=>hash('sha256',$key),'csrf'=>bin2hex(random_bytes(32))];go();
        }
        if(!$authenticated){http_response_code(403);exit('Nepieciešama pieslēgšanās.');}
        if($action==='logout'){$_SESSION=[];session_destroy();go();}
        db()->beginTransaction();
        $cats=array_column(run('SELECT * FROM categories WHERE slug<>? ORDER BY id FOR UPDATE',[TALES_SLUG])->fetchAll(),null,'id');
        $id=(int)($_POST['id']??0); $cat=(int)($_POST['category']??0);
        if (in_array($action, ['tale-save','tale-delete'], true)) {
            saveTale($id, $action==='tale-delete');
            db()->commit();
            $_SESSION['notice']='Izmaiņas saglabātas.';
            header('Location: admin.php?view=tales',true,303);
            exit;
        }
        if(in_array($action, ['quote-save','quote-delete'], true)){
            if (($id || $action==='quote-delete') && !run('SELECT id FROM quotes WHERE id=? FOR UPDATE',[$id])->fetch()) {
                throw new DomainException('Citāts vairs nav pieejams.');
            }
            if ($action==='quote-delete') {
                run('DELETE FROM quotes WHERE id=?',[$id]);
            } else {
                [$body,$author]=quoteFields($_POST);
                if ($id) run('UPDATE quotes SET body=?, author=? WHERE id=?',[$body,$author,$id]);
                else run('INSERT INTO quotes(body,author) VALUES (?,?)',[$body,$author]);
            }
            db()->commit();
            $_SESSION['notice']='Izmaiņas saglabātas.';
            header('Location: admin.php?view=quotes',true,303);
            exit;
        }elseif($action==='category-save'){
            $name=field('name',180);
            if($id){
                if(!isset($cats[$id])) throw new DomainException('Rubrika vairs nav pieejama.');
                run('UPDATE categories SET name=? WHERE id=?',[$name,$id]);
            }else run('INSERT INTO categories(name,slug) VALUES (?,?)',[$name,'rubrika-'.bin2hex(random_bytes(8))]);
        }elseif($action==='category-delete'){
            if(!isset($cats[$id])) throw new DomainException('Rubrika vairs nav pieejama.');
            $rows=members($id);
            if($rows && ($cat===$id || !isset($cats[$cat]))) throw new DomainException('Izvēlieties rubriku, uz kuru pārvietot tekstus.');
            foreach($rows as $r){
                if($r['category_id']==$id){
                    run('UPDATE stories SET category_id=? WHERE id=?',[$cat,$r['id']]);
                    run('DELETE FROM extra_categories WHERE story_id=? AND category_id=?',[$r['id'],$cat]);
                }elseif($r['category_id']!=$cat) run('INSERT IGNORE INTO extra_categories VALUES (?,?)',[$r['id'],$cat]);
            }
            run('DELETE FROM categories WHERE id=?',[$id]);
        }elseif(in_array($action,['story-save','feature','story-delete'],true)){
            $r=$id ? run('SELECT * FROM stories WHERE id=? FOR UPDATE',[$id])->fetch() : null;
            if(!$r && ($id || $action!=='story-save')) throw new DomainException('Teksts vairs nav pieejams.');
            $show=(int)isset($_POST['featured']);
            if($action==='story-delete') run('DELETE FROM stories WHERE id=?',[$id]);
            elseif($action==='feature') run('UPDATE stories SET featured=?,position=IF(?=0,1000,position) WHERE id=?',[$show,$show,$id]);
            else {
                $title=field('title',255); $body=field('body');
                if(!isset($cats[$cat])) throw new DomainException('Izvēlieties rubriku.');
                if(!$r) run('INSERT INTO stories(slug,title,body,category_id,published,featured,extras) VALUES (?,?,?,?,CURRENT_DATE,?,?)',['teksts-'.bin2hex(random_bytes(8)),$title,$body,$cat,$show,'{}']);
                else {
                    $x=json_decode($r['extras'],true);
                    if($cat!=$r['category_id']){
                        run('DELETE FROM extra_categories WHERE story_id=?',[$id]);
                        unset($x['label']);
                    }
                    if($body!==$r['body']) unset($x['teaser'],$x['deck']);
                    run('UPDATE stories SET title=?,body=?,category_id=?,featured=?,position=IF(?=0,1000,position),original_html=?,extras=? WHERE id=?',[$title,$body,$cat,$show,$show,$body===$r['body']?$r['original_html']:null,json_encode($x,JSON_UNESCAPED_UNICODE),$id]);
                }
            }
        }elseif($action==='front-positions'){
            saveFrontPositions((int)$_POST['lead'], (int)$_POST['right']);
        }elseif($action==='settings'){
            run('UPDATE homepage SET headline=?,subtitle=?,phrase=? WHERE id=1',[field('headline',255),field('subtitle',5000),field('phrase',500)]);
        }else throw new DomainException('Nezināma darbība.');
        db()->commit();$_SESSION['notice']='Izmaiņas saglabātas.';go();
    }catch(DomainException|PDOException $e){
        if($authenticated && db()->inTransaction()) db()->rollBack();
        $error=$e instanceof DomainException?$e->getMessage():($e->getCode()==='23000'?'Šāds nosaukums jau ir lietots.':'Neizdevās saglabāt izmaiņas.');
        http_response_code(422);
    }
}
?>
<!doctype html><html lang="lv"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Satura pārvaldība · Pastāvēt</title>
<link rel="stylesheet" href="assets/css/admin.css"></head><body><main><header><a href="index.php">Uz sākumlapu</a><h1>Satura pārvaldība</h1></header>
<?php if($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<?php if(!$authenticated): ?><form method="post"><?=csrf()?><input type="hidden" name="action" value="login"><label>Administratora parole<input name="password" type="password" required autocomplete="current-password"></label><button>Pieslēgties</button></form>
<?php else:
$cats=run('SELECT * FROM categories WHERE slug<>? ORDER BY name',[TALES_SLUG])->fetchAll();
$view=$_GET['view']??'';$id=(int)($_GET['id']??0);
if(isset($_SESSION['notice'])){echo '<p role="status">'.h($_SESSION['notice']).'</p>';unset($_SESSION['notice']);} ?>
<nav><a href="admin.php#teksti">Teksti</a> · <a href="admin.php#rubrikas">Rubrikas</a> · <a href="admin.php#sakums">Sākumlapas teksti</a> · <a href="?view=quotes">Citāti un autori</a> · <a href="?view=tales">Īsās pasakas</a></nav>
<?php if ($view==='tales'): ?>
<div class="quote-heading"><h2>Īsās pasakas</h2><a href="?view=tale">Pievienot pasaku</a></div>
<table class="quote-table">
<thead><tr><th>Nosaukums</th><th>Kategorija</th><th>Papildu kategorija</th><th>Datums</th><th>Darbības</th></tr></thead>
<tbody><?php foreach (run('SELECT ID,text,category,category1,time FROM pasakas ORDER BY time DESC,ID DESC') as $tale): ?>
<tr><td><a href="pasaka-<?=$tale['ID']?>.html"><?=h($tale['text'])?></a></td>
<td><?=h($tale['category'] ?: '—')?></td>
<td><?=h($tale['category1'] ?: '—')?></td>
<td><?=h($tale['time'])?></td>
<td><a href="?view=tale&amp;id=<?=$tale['ID']?>">Labot</a> ·
<a href="?view=delete-tale&amp;id=<?=$tale['ID']?>">Dzēst</a></td></tr>
<?php endforeach ?></tbody></table>
<?php elseif ($view==='tale' || $view==='delete-tale'):
$tale = $id ? run('SELECT * FROM pasakas WHERE ID=?',[$id])->fetch() : [];
if (!$tale && ($id || $view==='delete-tale')): ?><p>Pasaka nav atrasta.</p>
<?php else: ?>
<form method="post"><?=csrf()?><input type="hidden" name="id" value="<?=$id?>">
<?php if ($view==='delete-tale'): ?>
<h2>Vai dzēst pasaku “<?=h($tale['text'])?>”?</h2>
<button name="action" value="tale-delete">Apstiprināt dzēšanu</button>
<?php else:
if ($error && $action==='tale-save') $tale=array_filter($_POST,'is_string') + $tale; ?>
<h2><?=$id?'Labot pasaku':'Jauna pasaka'?></h2>
<label>Nosaukums<input required maxlength="255" name="text" value="<?=h($tale['text']??'')?>"></label>
<label>Pasakas teksts<textarea required rows="16" name="content"><?=h($tale['content']??'')?></textarea></label>
<label>Datums<input type="date" required name="time" value="<?=h($tale['time']??date('Y-m-d'))?>"></label>
<label>Autors<input maxlength="64" name="author" value="<?=h($tale['author']??'')?>"></label>
<?php foreach (['category'=>'Kategorija', 'category1'=>'Papildu kategorija'] as $name=>$label): ?>
<label><?=h($label)?>
<select name="<?=$name?>">
    <option value=""><?= $name==='category' ? 'Izvēlieties kategoriju' : 'Bez papildu kategorijas' ?></option>
    <?php foreach (TALE_CATEGORIES as $option): ?>
    <option value="<?=h($option)?>" <?=($tale[$name]??'')===$option ? 'selected' : ''?>><?=h($option)?></option>
    <?php endforeach ?>
</select></label>
<?php endforeach ?>
<label>Saite<input maxlength="99" name="link" value="<?=h($tale['link']??'')?>"></label>
<button name="action" value="tale-save">Saglabāt</button>
<?php endif ?> <a href="?view=tales">Atcelt</a></form>
<?php endif ?>
<?php elseif($view==='quotes'): ?>
<div class="quote-heading"><h2 id="quotes-title">Citāti un autori</h2><a href="?view=quote">Pievienot citātu</a></div>
<table class="quote-table" aria-labelledby="quotes-title">
<thead><tr><th scope="col">Citāts</th><th scope="col">Autors</th><th scope="col">Darbības</th></tr></thead>
<tbody><?php foreach(run('SELECT * FROM quotes ORDER BY id DESC') as $quote): ?>
<tr><td><?=h($quote['body'])?></td><td><?=h($quote['author'] ?: 'Bez autora')?></td>
<td><a href="?view=quote&amp;id=<?=(int)$quote['id']?>">Labot</a> ·
<a href="?view=delete-quote&amp;id=<?=(int)$quote['id']?>">Dzēst</a></td></tr>
<?php endforeach ?></tbody></table>
<?php elseif($view==='quote' || $view==='delete-quote'):
$quote=$id ? run('SELECT * FROM quotes WHERE id=?',[$id])->fetch() : null;
if(!$quote && ($id || $view==='delete-quote')): ?><p>Citāts nav atrasts.</p>
<?php else: ?><form method="post"><?=csrf()?><input type="hidden" name="id" value="<?=$id?>">
<?php if($view==='delete-quote'): ?><h2>Vai dzēst citātu?</h2>
<blockquote><?=h($quote['body'])?></blockquote><p><?=h($quote['author'])?></p>
<button name="action" value="quote-delete">Apstiprināt dzēšanu</button>
<?php else: ?><h2><?=$id?'Labot citātu':'Pievienot citātu'?></h2>
<label>Citāts<textarea required maxlength="10000" name="t"><?=h($quote['body']??'')?></textarea></label>
<label>Autors (pēc izvēles)<input maxlength="255" name="a" value="<?=h($quote['author']??'')?>"></label>
<button name="action" value="quote-save">Saglabāt</button><?php endif ?>
<a href="?view=quotes">Atcelt</a></form><?php endif ?>
<?php elseif($view==='story' || $view==='category' || $view==='delete-story' || $view==='delete-category'):
$isStory=in_array($view,['story','delete-story'],true);
$row=$id?run($isStory?'SELECT * FROM stories WHERE id=?':'SELECT * FROM categories WHERE id=?',[$id])->fetch():[];
if($id && !$row): ?><p>Ieraksts nav atrasts.</p>
<?php elseif(str_starts_with($view,'delete-')): $occupied=!$isStory && members($id); ?>
<h2>Dzēšanas apstiprinājums</h2><p>Vai dzēst <?= $isStory?'tekstu':'rubriku' ?> “<?=h($row[$isStory?'title':'name']??'')?>”?</p>
<form method="post"><?=csrf()?><input type="hidden" name="action" value="<?=$isStory?'story-delete':'category-delete'?>"><input type="hidden" name="id" value="<?=$id?>">
<?php if($occupied): ?><label>Pārvietot tekstus uz rubriku<select required name="category"><option value="">Izvēlieties rubriku</option><?php options($cats,0,$id) ?></select></label><?php endif ?><button>Apstiprināt dzēšanu</button> <a href="admin.php">Atcelt</a></form>
<?php else: ?><h2><?=$isStory?($id?'Labot tekstu':'Jauns teksts'):($id?'Pārdēvēt rubriku':'Jauna rubrika')?></h2>
<form method="post"><?=csrf()?><input type="hidden" name="action" value="<?=$isStory?'story-save':'category-save'?>"><input type="hidden" name="id" value="<?=$id?>">
<?php if($isStory): ?><label>Virsraksts<input required maxlength="255" name="title" value="<?=h($row['title']??'')?>"></label><label>Saturs<textarea required name="body" rows="14"><?=h($row['body']??'')?></textarea></label><label>Rubrika<select required name="category"><?php options($cats,(int)($row['category_id']??0)) ?></select></label><label><input type="checkbox" name="featured" <?=!empty($row['featured'])?'checked':''?>> Rādīt sākumlapā</label>
<?php else: ?><label>Rubrikas nosaukums<input required maxlength="180" name="name" value="<?=h($row['name']??'')?>"></label><?php endif ?><button>Saglabāt</button> <a href="admin.php">Atcelt</a></form><?php endif ?>
<?php else: ?><section id="izvietojums">
<h2>Sākumlapas pirmie divi teksti</h2>
<form method="post">
<?=csrf()?><input type="hidden" name="action" value="front-positions">
<?php $choices=run('SELECT id,title,position,featured FROM stories ORDER BY title')->fetchAll();
foreach ([1=>['lead','Galvenais teksts ar lielo virsrakstu'], 2=>['right','Teksts pa labi']] as $position=>[$fieldName,$label]): ?>
<label><?=h($label)?><select name="<?=$fieldName?>">
<option value="0">Tukša vieta</option>
<?php foreach ($choices as $choice): ?>
<option value="<?=(int)$choice['id']?>" <?=$choice['featured'] && (int)$choice['position']===$position?'selected':''?>><?=h($choice['title'])?></option>
<?php endforeach ?></select></label>
<?php endforeach ?>
<p>Pārējie teksti ar atzīmi “Rādīt sākumlapā” parādās aktuālajā izlasē.</p>
<button>Saglabāt izvietojumu</button></form></section>
<section id="teksti"><h2>Teksti</h2><a href="?view=story">Izveidot tekstu</a>
<?php foreach(run('SELECT s.*,c.name FROM stories s JOIN categories c ON c.id=s.category_id ORDER BY published DESC,s.id DESC') as $r): ?><article><h3><a href="<?=urlOf($r)?>"><?=h($r['title'])?></a></h3><p><?=h($r['name'])?> · <a href="?view=story&amp;id=<?=$r['id']?>">Labot</a> · <a href="?view=delete-story&amp;id=<?=$r['id']?>">Dzēst</a></p><form method="post"><?=csrf()?><input type="hidden" name="action" value="feature"><input type="hidden" name="id" value="<?=$r['id']?>"><label><input type="checkbox" name="featured" <?=$r['featured']?'checked':''?>> Rādīt sākumlapā</label><button>Saglabāt atlasi</button></form></article><?php endforeach ?></section>
<section id="rubrikas"><h2>Rubrikas</h2><a href="?view=category">Izveidot rubriku</a><ul><?php foreach($cats as $c): ?><li><a href="<?=urlOf($c)?>"><?=h($c['name'])?></a> (<?=count(members($c['id']))?>) · <a href="?view=category&amp;id=<?=$c['id']?>">Pārdēvēt</a> · <a href="?view=delete-category&amp;id=<?=$c['id']?>">Dzēst</a></li><?php endforeach ?></ul></section>
<section id="sakums"><h2>Sākumlapas teksti</h2><form method="post"><?=csrf()?><input type="hidden" name="action" value="settings"><?php $settings=run('SELECT * FROM homepage WHERE id=1')->fetch(); foreach(['headline'=>'Galvenais virsraksts','subtitle'=>'Apakšvirsraksts','phrase'=>'Īsā frāze'] as $keyName=>$label): ?><label><?=h($label)?><textarea required name="<?=$keyName?>" rows="<?=$keyName==='subtitle'?6:2?>"><?=h($settings[$keyName])?></textarea></label><?php endforeach ?><button>Saglabāt sākumlapas tekstus</button></form></section>
<?php endif ?><form method="post"><?=csrf()?><input type="hidden" name="action" value="logout"><button>Izrakstīties</button></form><?php endif ?></main></body></html>
