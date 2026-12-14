<?php
require_once 'Recipe.php';

$recipe = new Recipe();
$id = $_GET['id'] ?? null;

if (!$id || !is_numeric($id)) {
    die("Nepareizs vai trūkstošs ID.");
}

$data = $recipe->getById($id);

if (!$data) {
    echo "<p>Recepte nav atrasta.</p><a href='index.php'>Atpakaļ</a>";
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($data['receptes_nosaukums']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<main>
    <body>
    <main class="recipe-view">
        <div class="recipe-box">
            <h2><?= htmlspecialchars($data['receptes_nosaukums']) ?></h2>
            <p><strong>Grupa:</strong> <?= htmlspecialchars($data['grupa']) ?></p>
            <p><strong>Sastāvdaļas:</strong><br><?= nl2br(htmlspecialchars($data['sastavdalas'])) ?></p>
            <p><strong>Pagatavošana:</strong><br><?= nl2br(htmlspecialchars($data['pagatavosana'])) ?></p>
            <p><strong>Piezīmes:</strong><br><?= nl2br(htmlspecialchars($data['piezimes'])) ?></p>

            <div class="button-row">
                <a href="export_single_word.php?id=<?= $data['id'] ?>" class="btn">⬇️ Eksportēt uz Word</a>
                <a href="javascript:history.back()" class="btn secondary">← Atpakaļ</a>
            </div>

        </div>
    </main>
</body>

</main>
</html>
