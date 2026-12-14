<?php
require_once 'Recipe.php';
$recipe = new Recipe();
$grupa = $_GET['grupa'] ?? '';
$results = [];

if ($grupa) {
    $results = $recipe->search($grupa); // atkārtoti izmanto `search()` metodi
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($grupa) ?> receptes</title>
    <link rel="stylesheet" href="style.css">
</head>
<h2>Receptes grupā: <?= htmlspecialchars($grupa) ?></h2>
<div class="button-row">
    <a href="export_word.php?grupa=<?= urlencode($grupa) ?>" class="btn">⬇️ Eksportēt uz Word</a>
    <a href="index.php" class="btn secondary">← Atpakaļ</a>
</div>

<?php if ($results): ?>
    <div class="table-wrapper">
        <table border="1">
            <tr><th>Nosaukums</th><th>Sastāvdaļas</th><th>Pagatavošana</th><th>Piezīmes</th></tr>
            <?php foreach ($results as $r): ?>
            <tr>
                <td><a href="recipe_view.php?id=<?= $r['id'] ?>">
                    <?= htmlspecialchars($r['receptes_nosaukums']) ?>
                </a></td>
                <td><?= nl2br(htmlspecialchars($r['sastavdalas'])) ?></td>
                <td><?= nl2br(htmlspecialchars($r['pagatavosana'])) ?></td>
                <td><?= nl2br(htmlspecialchars($r['piezimes'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <!-- Mobilais izkārtojums -->
    <?php foreach ($results as $r): ?>
        <div class="card">
            <h3>
                <a href="recipe_view.php?id=<?= $r['id'] ?>">
                    <?= htmlspecialchars($r['receptes_nosaukums']) ?>
                </a>
            </h3>
            <p><strong>Sastāvdaļas:</strong><br><?= nl2br(htmlspecialchars($r['sastavdalas'])) ?></p>
            <p><strong>Pagatavošana:</strong><br><?= nl2br(htmlspecialchars($r['pagatavosana'])) ?></p>
            <p><strong>Piezīmes:</strong><br><?= nl2br(htmlspecialchars($r['piezimes'])) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>Šajā grupā nav recepšu.</p>
<?php endif; ?>
</body>
</html>