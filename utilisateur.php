<?php

session_start();
// Connexion à la base
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}


$role = $conn->query("SELECT id_role, nom_role FROM role");
$structure = $conn->query("SELECT id_structure, nom_structure FROM structure");
$service = $conn->query("SELECT id_service, nom_service FROM service");
$region = $conn->query("SELECT id_region, nom_region FROM region");
$departement = $conn->query("SELECT id_departement, nom_departement FROM departement");

$message = ""; // 🟢 contiendra le message à afficher

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $id_role = (int) $_POST['id_role'];
    $id_service = !empty ($_POST['id_service']) ? (int) $_POST['id_service'] : NULL;
    $id_structure = !empty($_POST['id_structure']) ? (int) $_POST['id_structure'] : NULL;
     $id_region = !empty($_POST['id_region']) ? (int) $_POST['id_region'] : NULL;
      $id_departement = !empty($_POST['id_departement']) ? (int) $_POST['id_departement'] : NULL;


    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $regex = '/^[A-Za-z0-9_]+$/';

$erreurs = [];

if (!preg_match($regex, $username)) {
    $erreurs[] = "⚠️ Le nom d'utilisateur ne doit contenir que des lettres, chiffres ou le tiret de 8 (_).";
}

if (!preg_match($regex, $password)) {
    $erreurs[] = "⚠️ Le mot de passe ne doit contenir que des lettres, chiffres ou le tiret de 8 (_).";
}

    

    if (!empty($erreurs)) {
        // 🔴 on regroupe les erreurs
        $message = "<div class='alert alert-danger'>" . implode("<br>", $erreurs) . "</div>";
    } else {
        if ($id_structure !== NULL) {
            $sql = "INSERT INTO utilisateur (username, password, id_role, id_structure, id_service, id_region, id_departement) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssiiiii", $username, $hashedPassword, $id_role, $id_structure, $id_service, $id_region, $id_departement);
        } else {
            $sql = "INSERT INTO utilisateur (username, password, id_role, id_structure, id_service,id_region , id_departement) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssiiiii", $username, $hashedPassword, $id_role, $id_structure,$id_service, $id_region, $id_departement );
        }

        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>✅ Utilisateur ajouté avec succès !</div>";
        } else {
            $message = "<div class='alert alert-danger'>❌ Erreur : " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}
?>



<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Créer un utilisateur</title>
  <link rel="stylesheet" href="../css/bootstrap.min.css">
  <style>
    *{
      padding: 0;
      margin: 0;
      box-sizing: border-box;
    }

    body {
      background-color: #77d1efff;
      padding: 0 10px;
      display: flex;
    }

   

    .main-content {
      margin-left: 150px;
      padding: 20px;
      width: calc(100% - 270px);
    }

    .container {
      border: 5px solid black;
      max-width: 1000px;
      background-color: white;
      margin: 20px auto;
      padding: 30px;
      box-shadow: 5px 5px 5px rgba(1, 53, 239, 0.5);
      border-radius: 5px;
    }

    h2 {
      font-size: 24px;
      font-weight: 700;
      margin-bottom: 25px;
      color: black;
      text-transform: uppercase;
      text-align: center;
      box-shadow: 1px 4px 8px blue;
    }

    form {
      width: 100%;
    }

    input, select {
      margin-bottom: 15px;
      display: flex;
      align-items: center;
      border: 2px solid black;
      width: 100%;
      height: 30px;
      border-radius: 5px;
    }

    label {
      width: 200px;
      margin-right: 10px;
      font-size: 16px;
      font-weight: bold;
      color: black;
    }

    button {
      border: 5px solid #ccc;
      color: black;
      background-color: gray;
      width: 150px;
      height: 25px;
      border-radius: 5px;
      margin-right: 130px;
      font-weight: bold;
      box-shadow: 1px 5px 7px #77d1efff;
      
    }

   
  </style>
</head>
<body>


<!-- Main Content -->
<div class="main-content">

  <div class="container">
    <h2>Créer un utilisateur</h2>
     <?php if (!empty($message)) echo $message; ?>

    <form method="POST" action="">
      <label>Nom d'utilisateur :</label><br>
      <input type="text" name="username" required><br><br>

      <label>Mot de passe :</label><br>
      <input type="password" name="password" required><br><br>

      <label>Rôle :</label><br>
      <select name="id_role" required>
        <option value="">-- Choisir un role--</option>
       <?php while ($row = $role->fetch_assoc()) {
  echo "<option value='{$row['id_role']}'>{$row['nom_role']}</option>";
} ?>
       
      </select><br><br>

      <label>Service :</label><br>
      <select name="id_service" required>
        <option value="">-- Aucun service(NULL) --</option>
        <?php while ($row = $service->fetch_assoc()) {
          echo "<option value='{$row['id_service']}'>{$row['nom_service']}</option>";
        } ?>
      </select><br><br>

     <label>Structure :</label><br>
<select name="id_structure">
  <option value="">-- Aucune structure (NULL) --</option>
  <?php while ($row = $structure->fetch_assoc()) {
    echo "<option value='{$row['id_structure']}'>{$row['nom_structure']}</option>";
  } ?>
</select><br><br>

 <label>Region :</label><br>
<select name="id_structure">
  <option value="">-- Aucune Region (NULL) --</option>
  <?php while ($row = $region->fetch_assoc()) {
    echo "<option value='{$row['id_region']}'>{$row['nom_region']}</option>";
  } ?>
</select><br><br>

 <label>Departement :</label><br>
<select name="id_departement">
  <option value="">-- Aucun departement (NULL) --</option>
  <?php while ($row = $departement->fetch_assoc()) {
    echo "<option value='{$row['id_departement']}'>{$row['nom_departement']}</option>";
  } ?>
</select><br><br>



      <button type="submit">Créer</button>
  <button type="button" class="btn-annuler" onclick="window.location.href='User.php'">
  <i class="fas fa-times"></i> Annuler
</button>
    </form>
  </div>
</div>

</body>
</html>
