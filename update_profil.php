<?php
session_start();
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

// Sécurisation des données reçues
$id_user   = $_POST['id_user'] ?? null;
$username  = trim($_POST['username'] ?? '');
$password  = $_POST['password'] ?? '';
$photo_path = "";

// Hachage du mot de passe si rempli
$hashed_password = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : null;

// Gestion de la photo
if (!empty($_FILES['photo']['name'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $filename = time() . "_" . basename($_FILES["photo"]["name"]);
    $photo_path = $target_dir . $filename;
    move_uploaded_file($_FILES["photo"]["tmp_name"], $photo_path);
}

// Construction dynamique de la requête
$sql = "UPDATE utilisateur SET username=?";
$params = [$username];
$types = "s";

if ($hashed_password) {
    $sql .= ", password=?";
    $params[] = $hashed_password;
    $types .= "s";
}

if ($photo_path) {
    $sql .= ", photo=?";
    $params[] = $photo_path;
    $types .= "s";
}

$sql .= " WHERE id_user=?";
$params[] = $id_user;
$types .= "i";

// Préparation et exécution
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $_SESSION['message'] = "✅ Profil mis à jour avec succès.";
    header("Location: profil.php");
    exit();
} else {
    $_SESSION['message'] = "❌ Erreur : " . $conn->error;
    header("Location: profil.php");
    exit();
}
?>