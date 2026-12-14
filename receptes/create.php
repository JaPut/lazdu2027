<?php
require_once 'Recipe.php';
$recipe = new Recipe();
$groups = $recipe->getGroupsg();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Atbalsta gan izvēlēto, gan jaunu grupu
    $grupa = $_POST['grupa_select'] === '__custom__' ? $_POST['grupa_custom'] : $_POST['grupa_select'];

    $ok = $recipe->addRecipe(
        $grupa,
        $_POST['nosaukums'],
        $_POST['sastavdalas'],
        $_POST['pagatavosana'],
        $_POST['piezimes']
    );
    $msg = $ok ? "Receptes ieraksts saglabāts!" : "Kļūda saglabājot.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pievienot recepti</title>
    <link rel="stylesheet" href="style.css">
    <script>
        function toggleCustomGroup(select) {
            document.getElementById('custom-group').style.display = (select.value === '__custom__') ? 'block' : 'none';
        }
    </script>
</head>
<body>
<main class="centered-view">
    <div class="content-box">
        <div class="button-row">
            <a href="index.php" class="btn secondary">← Atpakaļ</a>
        </div>

        <h2>Pievienot recepti</h2>
        <?php if (isset($msg)) echo "<p>$msg</p>"; ?>

        <form method="POST">
            <label>Grupa:</label>
            <select name="grupa_select" onchange="toggleCustomGroup(this)" required>
                <option value="" disabled selected>-- Izvēlies grupu --</option>
                <?php foreach ($groups as $g): ?>
                    <option value="<?= htmlspecialchars($g['grupa']) ?>"><?= htmlspecialchars($g['grupa']) ?></option>
                <?php endforeach; ?>
                <option value="__custom__">+ Pievienot jaunu grupu</option>
            </select>

            <div id="custom-group" style="display:none;">
                <label>Jauna grupa:</label>
                <input type="text" name="grupa_custom">
            </div>

            <label>Nosaukums:</label>
            <input type="text" name="nosaukums" required>

            <label>Sastāvdaļas:</label>
            <textarea name="sastavdalas" required></textarea>

            <label>Pagatavošana:</label>
            <textarea name="pagatavosana" required></textarea>

            <label>Piezīmes:</label>
            <textarea name="piezimes"></textarea>

            <input type="submit" value="Saglabāt" class="btn">
        </form>
    </div>
</main>
</body>
</html>
