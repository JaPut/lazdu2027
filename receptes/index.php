<?php
require_once 'Recipe.php';
$recipe = new Recipe();
$grupas = $recipe->getGroups();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katram kas vēlas</title>
    <link rel="stylesheet" href="style.css?v2">
</head>
<body>
<header>
    <h1>Ēdienu receptes</h1>
    <nav>
        <a href="create.php">➕ Pievienot recepti</a>
        <a href="search.php">🔍 Meklēt recepti</a>
    </nav>
</header>

<div class="container">
<?php foreach ($grupas as $g): ?>
    <a href="group.php?grupa=<?= urlencode($g['grupa']) ?>" style="text-decoration:none; color:inherit;">
        <div class="group-box">
            <p><strong><?= htmlspecialchars($g['grupa']) ?></strong></p>
            <p></p>
        </div>
    </a>
<?php endforeach; ?>
</div>
</body>
</html>
