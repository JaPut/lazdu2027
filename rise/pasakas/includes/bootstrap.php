<?php
// includes/bootstrap.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

$pdo = Database::connect();
$CATEGORIES = get_categories($pdo);
