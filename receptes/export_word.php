<?php
require_once 'Recipe.php';
$recipe = new Recipe();

header("Content-Type: application/vnd.ms-word");
header("Content-Disposition: attachment;Filename=receptes.doc");

$grupa = $_GET['grupa'] ?? '';
$results = $grupa ? $recipe->search($grupa) : [];
?>

<html>
<head><meta charset="UTF-8"><title><?= htmlspecialchars($grupa) ?> receptes</title></head>
<body>
<h2>Receptes grupā: <?= htmlspecialchars($grupa) ?></h2>

<?php if ($results): ?>
    <table border="1" cellpadding="5">
        <tr>
            <th>Nosaukums</th>
            <th>Sastāvdaļas</th>
            <th>Pagatavošana</th>
            <th>Piezīmes</th>
        </tr>
        <?php foreach ($results as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['receptes_nosaukums']) ?></td>
            <td><?= nl2br(htmlspecialchars($r['sastavdalas'])) ?></td>
            <td><?= nl2br(htmlspecialchars($r['pagatavosana'])) ?></td>
            <td><?= nl2br(htmlspecialchars($r['piezimes'])) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>Nav datu eksportam.</p>
<?php endif; ?>
</body>
</html>