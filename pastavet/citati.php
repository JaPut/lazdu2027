<?php
declare(strict_types=1);
require __DIR__.'/app/store.php';
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');
try {
    echo json_encode(publicQuotes(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    echo '{"error":"Citātus neizdevās ielādēt."}';
}
