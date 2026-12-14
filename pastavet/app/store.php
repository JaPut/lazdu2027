<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';

function connectDb(string $user, string $password, bool $select = true): PDO {
    $dsn = 'mysql:host=127.0.0.1;charset=utf8mb4'.($select ? ';dbname=pastavet_tulit' : '');
    return new PDO($dsn, $user, $password, [
        PDO::ATTR_TIMEOUT => 3, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
}
function db(): PDO {
    static $conn;
    return $conn ??= connectDb('pastavet_tulit_app', require __DIR__.'/db-password.php');
}
function run(string $sql, array $args=[]): PDOStatement {
    $q=db()->prepare($sql);
    $q->execute($args);
    return $q;
}
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function urlOf(array $row): string { return h($row['slug']).'.html'; }
const TALES_SLUG = 'rubrika-isas-pasakas';

function categoryItems(array $category): array {
    if ($category['slug'] !== TALES_SLUG) return members($category['id']);
    return run("SELECT CONCAT('pasaka-', ID) AS slug, text AS title, time AS published, category, category1
                FROM pasakas ORDER BY time DESC, ID DESC")->fetchAll();
}

function members(int $category): array {
    return run('SELECT s.* FROM stories s WHERE s.category_id=? OR EXISTS (SELECT 1 FROM extra_categories e WHERE e.story_id=s.id AND e.category_id=?) ORDER BY published DESC,id DESC',[$category,$category])->fetchAll();
}

/** Called inside the administrator's content transaction. */
function saveFrontPositions(int $lead, int $right): void {
    if ($lead && $lead === $right) {
        throw new DomainException('Abām vietām izvēlieties atšķirīgus tekstus.');
    }
    foreach ([$lead, $right] as $id) {
        if ($id && !run('SELECT id FROM stories WHERE id=? FOR UPDATE', [$id])->fetchColumn()) {
            throw new DomainException('Izvēlētais teksts vairs nav pieejams.');
        }
    }
    run('UPDATE stories SET position=1000 WHERE position IN (1,2)');
    foreach ([1 => $lead, 2 => $right] as $position => $id) {
        if ($id) run('UPDATE stories SET featured=1, position=? WHERE id=?', [$position, $id]);
    }
}

function publicQuotes(): array {
    return run('SELECT body AS t, author AS a FROM quotes ORDER BY id DESC')->fetchAll();
}
function quoteFields(array $input): array {
    $text = $input['t'] ?? null;
    $author = $input['a'] ?? '';
    if (!is_string($text) || trim($text) === '' || mb_strlen($text) > 10000) {
        throw new DomainException('Ievadiet citātu līdz 10 000 rakstzīmēm.');
    }
    if (!is_string($author) || mb_strlen($author) > 255) {
        throw new DomainException('Autora vārds var būt līdz 255 rakstzīmēm.');
    }
    return [trim($text), trim($author)];
}
