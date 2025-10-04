<?php
session_start();
if (!isset($_SESSION['id_region'])) {
    http_response_code(403);
    exit("Non autorisé");
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

$id_region = (int) $_SESSION['id_region'];
$id = intval($_POST['id'] ?? 0);

if ($id > 0) {
    $stmt = $conn->prepare("DELETE FROM equipement WHERE id_equipement=? AND id_region=?");
    $stmt->bind_param("ii", $id, $id_region);
    $stmt->execute();
    $stmt->close();
    echo "OK";
} else {
    echo "Erreur";
}
?>
