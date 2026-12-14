<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Atļauts tikai POST pieprasījums.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'Nederīgs JSON pieprasījums.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$quote = [
    't' => trim((string)($input['t'] ?? '')),
    'a' => trim((string)($input['a'] ?? '')),
];

if ($quote['t'] === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Citāts nedrīkst būt tukšs.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$file = __DIR__ . DIRECTORY_SEPARATOR . 'user_quotes.json';
$handle = fopen($file, 'c+');

if (!$handle) {
    http_response_code(500);
    echo json_encode(['error' => 'Neizdevās atvērt citātu failu.'], JSON_UNESCAPED_UNICODE);
    exit;
}

flock($handle, LOCK_EX);
$contents = stream_get_contents($handle);
$quotes = json_decode($contents ?: '[]', true);

if (!is_array($quotes)) {
    $quotes = [];
}

array_unshift($quotes, $quote);
$quotes = array_values(array_filter($quotes, static function ($item): bool {
    return is_array($item) && trim((string)($item['t'] ?? '')) !== '';
}));

rewind($handle);
ftruncate($handle, 0);
fwrite($handle, json_encode($quotes, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($handle);
flock($handle, LOCK_UN);
fclose($handle);

echo json_encode(['ok' => true, 'quotes' => $quotes], JSON_UNESCAPED_UNICODE);
