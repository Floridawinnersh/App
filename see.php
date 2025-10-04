<?php
session_start();

// Connexion à la base
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$id_user = $_SESSION['id_user']; 

// Récupération des infos utilisateur
$sql = "SELECT username, password, photo, id_role 
        FROM utilisateur 
        WHERE id_user = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Déterminer la page de retour selon le rôle
switch ((int)$user['id_role']) {
    case 1:
        $redirectPage = 'accueil_profil.php';
        break;
    case 2:
        $redirectPage = 'accueil.php';
        break;
    case 3:
        $redirectPage = 'acc.php';
        break;
    default:
        $redirectPage = 'accueil.php';
        break;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Voir mon profil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(to right, #77d1ef, #e3eaf0);
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .profil-box {
            background-color: #fff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            width: 400px;
            text-align: center;
        }

        .photo-wrapper {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
            border-radius: 50%;
            overflow: hidden;
            box-shadow: 0 0 0 5px #fff, 0 0 15px rgba(0,0,0,0.2);
        }

        .photo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        h2 {
            margin-bottom: 20px;
            color: #333;
        }

        .info {
            text-align: left;
            margin-top: 20px;
        }

        .info label {
            font-weight: bold;
            color: #555;
            display: block;
            margin-top: 10px;
        }

        .info input {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            background-color: #f9f9f9;
        }

        .btn-modifier {
            display: inline-block;
            background-color: #007BFF;
            color: white;
            padding: 12px 20px;
            margin-top: 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            transition: background-color 0.3s ease;
        }

        .btn-modifier:hover {
            background-color: #0056b3;
        }

        .btn-annuler {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            background-color:#77d1ef;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s, transform 0.2s;
            margin-top: 25px;
        }

        .btn-annuler:hover {
            background-color: #5bc2e4;
            transform: scale(1.03);
        }
    </style>
</head>
<body>
    <div class="profil-box">
        <div class="photo-wrapper">
            <img src= "uploads/contacts_8483659.png"  alt="">

        </div>

        <h2><?= htmlspecialchars($user['username']) ?></h2>

        <div class="info">
            <label>Nom d'utilisateur :</label>
            <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled>

            <label>Mot de passe :</label>
            <input type="password" value="<?= htmlspecialchars($user['password']) ?>" disabled>
        </div>

        <p style="margin-top: 25px;">
            <a href="profil.php" class="btn-modifier">✏️ Modifier mon profil</a>
            <button type="button" class="btn-annuler" onclick="window.location.href='<?= $redirectPage ?>'">
                <i class="fas fa-times"></i> Annuler
            </button>
        </p>
    </div>
</body>
</html>
