<?php
session_start();

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
}

// Vérifie si la colonne 'photo' existe, sinon l'ajoute
$check = $conn->query("SHOW COLUMNS FROM utilisateur LIKE 'photo'");
if ($check->num_rows === 0) {
    $conn->query("ALTER TABLE utilisateur ADD photo VARCHAR(255) AFTER password");
}

// Exemple : récupérer l'utilisateur avec l'ID 1
$id_user = 1;
$sql = "SELECT * FROM utilisateur WHERE id_user = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil</title>
    <style>
           
    body {
        font-family: 'Segoe UI', sans-serif;
        background: linear-gradient(to right, #77d1efff, #e3eaf0);
        padding: 60px;
    }
     .btn-retour {
    display: inline-block;
    background-color: #6c757d;
    color: white;
    padding: 8px 14px;
    margin-bottom: 20px;
    border-radius: 5px;
    text-decoration: none;
    font-weight: bold;
    transition: background-color 0.3s ease;
    margin: 10px;
    margin-left: 150px;
}

.btn-retour:hover {
    background-color: #5a6268;
}

    .profil-container {
        max-width: 500px;
        margin: auto;
        background-color: #fff;
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 0 20px rgba(0,0,0,0.1);
        position: relative;
    }

    .photo-wrapper {
        width: 120px;
        height: 120px;
        margin: -80px auto 20px;
        border-radius: 50%;
        overflow: hidden;
        box-shadow: 0 0 0 5px #fff, 0 0 15px rgba(0,0,0,0.2);
        position: relative;
        z-index: 2;
    }

    .photo-wrapper img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 50%;
    }

    form label {
        display: block;
        margin-top: 20px;
        font-weight: bold;
        color: #333;
    }

    form input[type="text"],
    form input[type="password"],
    form input[type="file"] {
        width: 100%;
        padding: 10px;
        margin-top: 8px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 14px;
    }

    button {
        margin-top: 25px;
        padding: 12px 20px;
        background-color: #007BFF;
        color: white;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        transition: background-color 0.3s ease;
        width: 100%;
    }

    button:hover {
        background-color: #0056b3;
    }
    .alert-message {
    background-color: #d4edda;
    color: #155724;
    padding: 12px;
    margin-bottom: 20px;
    border: 1px solid #c3e6cb;
    border-radius: 6px;
    text-align: center;
    font-weight: bold;
    font-size: 16px;
    opacity: 1;
    transition: opacity 1s ease;
}

    </style>
</head>
<body>
     <?php if (isset($_SESSION['message'])): ?>
    <div class="alert-message" id="confirmation-message">
        <?= $_SESSION['message'] ?>
        <?php unset($_SESSION['message']); ?>
    </div>
<?php endif; ?>
<form method="post" action="update_profil.php" enctype="multipart/form-data">
   <div class="profil-container">
    <div class="photo-wrapper">
        <img src="<?= htmlspecialchars($user['photo']) ?>" alt="Photo de profil">
    </div>

    <form method="post" action="update_profil.php" enctype="multipart/form-data">
        <label>Nom d'utilisateur :</label>
        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

        <label>Mot de passe :</label>
        <input type="password" name="password" placeholder="Nouveau mot de passe">

        <label>Changer la photo :</label>
        <input type="file" name="photo">

        <input type="hidden" name="id_user" value="<?= $user['id_user'] ?>">
        <button type="submit">💾 Mettre à jour</button>
        <a href="accueil_profil.php" class="btn-retour">Retour à la page principale </a>
    </form>
</div>


    
<script>
    setTimeout(function() {
        const msg = document.getElementById('confirmation-message');
        if (msg) {
            msg.style.opacity = 0;
            setTimeout(() => msg.remove(), 1000);
        }
    }, 7000);
</script>    
</body>
</html>

