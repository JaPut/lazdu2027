<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'Recipe.php';
$recipe = new Recipe();

$id = $_GET['id'] ?? null;
$data = $id ? $recipe->getById($id) : null;

if (!$data) {
    die("Recepte nav atrasta.");
}

header("Content-Type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename=receptes_" . $data['id'] . ".doc");
?>

<html>
<head><meta charset="UTF-8"><title><?= htmlspecialchars($data['receptes_nosaukums']) ?></title></head>
<body>
<h2><?= htmlspecialchars($data['receptes_nosaukums']) ?></h2>
<p><strong>Grupa:</strong> <?= htmlspecialchars($data['grupa']) ?></p>
<p><strong>Sastāvdaļas:</strong><br><?= nl2br(htmlspecialchars($data['sastavdalas'])) ?></p>
<p><strong>Pagatavošana:</strong><br><?= nl2br(htmlspecialchars($data['pagatavosana'])) ?></p>
<p><strong>Piezīmes:</strong><br><?= nl2br(htmlspecialchars($data['piezimes'])) ?></p>
</body>
</html>
