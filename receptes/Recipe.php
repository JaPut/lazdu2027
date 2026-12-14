<?php
// Recipe.php
require_once 'db.php';

class Recipe {
    private $pdo;

    public function __construct() {
        $this->pdo = Database::connect();
    }

    public function addRecipe($grupa, $nosaukums, $sastavdalas, $pagatavosana, $piezimes) {
        $sql = "INSERT INTO receptes (grupa, receptes_nosaukums, sastavdalas, pagatavosana, piezimes)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([$grupa, $nosaukums, $sastavdalas, $pagatavosana, $piezimes]);
    }

    public function search($query) {
        $sql = "SELECT * FROM receptes
                WHERE grupa LIKE ? OR receptes_nosaukums LIKE ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(["%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getGroups() {
        $sql = "SELECT DISTINCT grupa FROM receptes";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id) {
    $sql = "SELECT * FROM receptes WHERE id = ?";
    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

public function getAll() {
    $sql = "SELECT * FROM receptes ORDER BY id DESC";
    return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

public function deleteById($id) {
    $stmt = $this->pdo->prepare("DELETE FROM receptes WHERE id = ?");
    return $stmt->execute([$id]);
}

public function updateRecipe($id, $grupa, $nosaukums, $sastavdalas, $pagatavosana, $piezimes) {
    $sql = "UPDATE receptes SET 
                grupa = ?, 
                receptes_nosaukums = ?, 
                sastavdalas = ?, 
                pagatavosana = ?, 
                piezimes = ?
            WHERE id = ?";
    $stmt = $this->pdo->prepare($sql);
    return $stmt->execute([$grupa, $nosaukums, $sastavdalas, $pagatavosana, $piezimes, $id]);
}

public function getGroupsg() {
    $sql = "SELECT DISTINCT grupa FROM receptes ORDER BY grupa";
    return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

}