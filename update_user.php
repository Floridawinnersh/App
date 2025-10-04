<?php
session_start();
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_user = $_POST['id_user'];
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("UPDATE utilisateur SET username = ?, password = ? WHERE id_user = ?");
    $stmt->bind_param("ssi", $username, $password, $id_user);

    if ($stmt->execute()) {
        header("Location: gerer_utilisateurs.php?success=1");
        exit;
    } else {
        header("Location: gerer_utilisateurs.php?error=1");
        exit;
    }
   
}
$conn->close();
?>
