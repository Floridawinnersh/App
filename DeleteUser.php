<?php
session_start();
$conn = new mysqli("localhost", "root", "", "sgpi");

$id = $_GET['id'] ?? null;
if (!$id) {
    $_SESSION['message'] = "❌ ID utilisateur manquant.";
    header("Location: User.php");
    exit();
}

// Supprimer l'utilisateur
$stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_user = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$_SESSION['message'] = "🗑️ Utilisateur supprimé avec succès.";
header("Location: User.php");
exit();
?>