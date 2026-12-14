<?php
require_once 'Recipe.php';
$recipe = new Recipe();
$recipes = $recipe->getAll(); // šī metode jāpievieno Recipe klasē

// Izdzēst pēc ID (GET pieprasījums ar confirm JS)
if (isset($_GET['delete'])) {
    $recipe->deleteById($_GET['delete']);
    header("Location: admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrēšana</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="centered-view gray-background">
    <div class="content-box">
        <div class="button-row">
            <a href="index.php" class="btn secondary">← Atpakaļ</a>
        </div>
        <h2>Administratora skats</h2>

        <?php if ($recipes): ?>
            <div class="table-wrapper">
                <table>
                    <tr>
                        <th>Nosaukums</th>
                        <th>Grupa</th>
                        <th>Darbības</th>
                    </tr>
                    <?php foreach ($recipes as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['receptes_nosaukums']) ?></td>
                            <td><?= htmlspecialchars($r['grupa']) ?></td>
                            <td>
                                <a href="update.php?id=<?= $r['id'] ?>" class="btn">Labot</a>
                                <a href="admin.php?delete=<?= $r['id'] ?>" class="btn secondary"
                                   onclick="return confirm('Vai tiešām dzēst šo recepti?')">Dzēst</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <p>Nav recepšu.</p>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
