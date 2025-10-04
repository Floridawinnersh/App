<?php
session_start();
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

if (isset($_GET['id'])) {
    $id_user = intval($_GET['id']);

    $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_user = ?");
    $stmt->bind_param("i", $id_user);

    if ($stmt->execute()) {
        header("Location: gerer_utilisateurs.php?deleted=1");
        exit;
    } else {
        header("Location: gerer_utilisateurs.php?error=1");
        exit;
    }
  
}
$conn->close();
?>
