<?php
require_once 'Recipe.php';
$recipe = new Recipe();
$results = [];

if (isset($_GET['query'])) {
    $results = $recipe->search($_GET['query']);
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meklēt receptes</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
 <main class="centered-view">
        <div class="content-box">
            <div class="button-row">
                <a href="index.php" class="btn secondary">← Atpakaļ</a>
            </div>

            <h2>Meklēt receptes</h2>
            <form method="GET">
                <input type="text" name="query" required placeholder="piem. zupa">
                <input type="submit" value="Meklēt" class="btn">
            </form>

<?php if ($results): ?>
    <h3>Rezultāti:</h3>
    <div class="table-wrapper">
        <table border="1">
            <tr><th>Grupa</th><th>Nosaukums</th><th>Sastāvdaļas</th><th>Pagatavošana</th><th>Piezīmes</th></tr>
            <?php foreach ($results as $r): ?>
            <tr>
                <td><?= htmlspecialchars($r['grupa']) ?></td>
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
<?php elseif (isset($_GET['query'])): ?>
    <p>Nav atrastu recepšu.</p>
<?php endif; ?>

</body>
</html>
