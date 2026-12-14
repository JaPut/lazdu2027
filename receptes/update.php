<?php
require_once 'Recipe.php';
$recipe = new Recipe();

$id = $_GET['id'] ?? null;
if (!$id || !is_numeric($id)) {
    die("Nepareizs ID.");
}

$data = $recipe->getById($id);
if (!$data) {
    die("Recepte nav atrasta.");
}

// Apstrādā labojumu
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $recipe->updateRecipe($id, $_POST['grupa'], $_POST['nosaukums'], $_POST['sastavdalas'], $_POST['pagatavosana'], $_POST['piezimes']);
    header("Location: admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Labot recepti</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="centered-view gray-background">
    <div class="content-box">
        <div class="button-row">
            <a href="admin.php" class="btn secondary">← Atpakaļ</a>
        </div>

        <h2>Labot recepti</h2>

        <form method="POST">
            <label>Grupa:</label>
            <input type="text" name="grupa" value="<?= htmlspecialchars($data['grupa']) ?>" required>

            <label>Nosaukums:</label>
            <input type="text" name="nosaukums" value="<?= htmlspecialchars($data['receptes_nosaukums']) ?>" required>

            <label>Sastāvdaļas:</label>
            <textarea name="sastavdalas" required><?= htmlspecialchars($data['sastavdalas']) ?></textarea>

            <label>Pagatavošana:</label>
            <textarea name="pagatavosana" required><?= htmlspecialchars($data['pagatavosana']) ?></textarea>

            <label>Piezīmes:</label>
            <textarea name="piezimes"><?= htmlspecialchars($data['piezimes']) ?></textarea>

            <input type="submit" value="Saglabāt izmaiņas" class="btn">
        </form>
    </div>
</main>
</body>
</html>
