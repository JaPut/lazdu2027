<?php
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/../app/store.php';
$root = connectDb(getenv('MYSQL_ADMIN_USER') ?: 'root', getenv('MYSQL_ADMIN_PASSWORD') ?: '', false);
$root->exec('CREATE DATABASE IF NOT EXISTS pastavet_tulit CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$root->exec('USE pastavet_tulit');
if (!$root->query("SELECT GET_LOCK('pastavet_tulit_migration', 30)")->fetchColumn()) throw new RuntimeException('Migrācija aizņemta.');
foreach (explode(';',file_get_contents(__DIR__.'/schema.sql')) as $sql) if (trim($sql)!=='') $root->exec($sql);
$keyFile=__DIR__.'/../app/db-password.php';
if (!is_file($keyFile)) {
    $key=bin2hex(random_bytes(32));
    if (!file_put_contents($keyFile,"<?php return ".var_export($key,true).";")) throw new RuntimeException('Neizdevās saglabāt savienojuma iestatījumus.');
}
$key = require $keyFile;
$account="'pastavet_tulit_app'@'localhost'";
$root->exec("CREATE USER IF NOT EXISTS $account IDENTIFIED BY ".$root->quote($key));
$root->exec("ALTER USER $account IDENTIFIED BY ".$root->quote($key));
foreach (["categories","stories","extra_categories","homepage","migrations","quotes","pasakas"] as $table) $root->exec("GRANT SELECT,INSERT,UPDATE,DELETE ON pastavet_tulit.$table TO $account");
db()->beginTransaction();
if (!run('SELECT version FROM migrations WHERE version=1')->fetch()) {
    $seed=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);
    $ids=[];
    foreach ($seed['categories'] as $slug=>$c) {
        run('INSERT INTO categories(slug,name) VALUES (?,?)',[$slug,$c['name']]);
        $ids[$slug]=db()->lastInsertId();
    }
    foreach ($seed['stories'] as $s) {
        run('INSERT INTO stories(slug,title,body,original_html,category_id,published,featured,position,extras) VALUES (?,?,?,?,?,?,?,?,?)',
            [$s['slug'],$s['title'],$s['body'],$s['original'],$ids[$s['category']],$s['date'],(int)($s['position']>0),$s['position'] ?: 1000,json_encode($s['extras'],JSON_UNESCAPED_UNICODE)]);
        $id=db()->lastInsertId();
        foreach ($seed['categories'] as $slug=>$c) if ($slug!==$s['category'] && in_array($s['slug'],$c['members'],true))
            run('INSERT INTO extra_categories VALUES (?,?)',[$id,$ids[$slug]]);
    }
    run('INSERT INTO homepage VALUES (1,?,?,?)',array_values($seed['settings']));
    run('INSERT INTO migrations VALUES (1)');
}
if (!run('SELECT version FROM migrations WHERE version=2')->fetch()) {
    $seed=json_decode(file_get_contents(__DIR__.'/seed.json'),true,512,JSON_THROW_ON_ERROR);
    foreach ($seed['stories'] as $s) {
        run("UPDATE stories SET extras=JSON_SET(extras,'$.archive_type',?) WHERE slug=? AND JSON_EXTRACT(extras,'$.archive_type') IS NULL",[$s['archive_type'],$s['slug']]);
    }
    run('INSERT INTO migrations VALUES (2)');
}
if (!run('SELECT version FROM migrations WHERE version=3')->fetch()) {
    // Keep the two stories that the previous homepage displayed first.
    $visible=run('SELECT id FROM stories WHERE featured=1 ORDER BY position,published DESC,id DESC LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
    saveFrontPositions((int)($visible[0]??0), (int)($visible[1]??0));
    run('INSERT INTO migrations VALUES (3)');
}
if (!run('SELECT version FROM migrations WHERE version=4')->fetch()) {
    $quotes = json_decode(file_get_contents(__DIR__.'/quotes-seed.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($quotes as $quote) {
        run('INSERT INTO quotes(body,author) VALUES (?,?)', [$quote['t'], $quote['a']]);
    }
    run('INSERT INTO migrations VALUES (4)');
}
if (!run('SELECT version FROM migrations WHERE version=5')->fetch()) {
    $quotes = json_decode(file_get_contents(__DIR__.'/quotes-additions.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach ($quotes as $quote) {
        if (!run('SELECT id FROM quotes WHERE BINARY body=? AND BINARY author=?', [$quote['t'], $quote['a']])->fetch()) {
            run('INSERT INTO quotes(body,author) VALUES (?,?)', [$quote['t'], $quote['a']]);
        }
    }
    run('INSERT INTO migrations VALUES (5)');
}
if (!run('SELECT version FROM migrations WHERE version=6')->fetch()) {
    if (!run('SELECT 1 FROM pasakas LIMIT 1')->fetchColumn()) {
        db()->exec(file_get_contents(__DIR__.'/pasakas-seed.sql'));
    }
    run("DELETE e FROM extra_categories e JOIN categories c ON c.id=e.category_id WHERE c.slug='rubrika-no-arhiva'");
    run("UPDATE categories SET name='Īsās pasakas', slug='rubrika-isas-pasakas' WHERE slug='rubrika-no-arhiva'");
    run('INSERT INTO migrations VALUES (6)');
}
db()->commit();
echo "Migrācija pabeigta.\n";

