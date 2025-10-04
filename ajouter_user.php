<?php
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Connexion échouée : " . $conn->connect_error);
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
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Modifier Utilisateur</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    body {
      font-family: 'Segoe UI', sans-serif;
      background-color: #f0f2f5;
    }
    .container {
      max-width: 500px;
      margin: 50px auto;
      padding: 25px;
      background-color: #fff;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }
    h2 {
      text-align: center;
      margin-bottom: 20px;
      color: #333;
    }
    label {
      display: block;
      margin-top: 15px;
      font-weight: 600;
      color: #555;
    }
    input, select {
      width: 100%;
      padding: 10px;
      margin-top: 6px;
      border: 1px solid #ccc;
      border-radius: 8px;
      font-size: 15px;
    }
    button {
      margin-top: 25px;
      width: 100%;
      padding: 12px;
      background-color: #007BFF;
      color: white;
      border: none;
      border-radius: 8px;
      font-size: 16px;
      font-weight: bold;
      cursor: pointer;
    }
    button:hover {
      background-color: #0056b3;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2><i class="fas fa-user-edit"></i> Modifier Utilisateur</h2>
    <form method="post" action="update_utilisateur.php">
      <input type="hidden" name="id_user" value="<?= $user['id_user'] ?>">

      <label>Nom d'utilisateur :</label>
      <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

      <label>Mot de passe :</label>
      <input type="password" name="password" placeholder="Laisser vide pour ne pas changer">

      <label>Rôle :</label>
      <select name="role" required>
        <option value="">-- Sélectionner --</option>
        <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
        <option value="utilisateur" <?= $user['role'] == 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
        <option value="superadmin" <?= $user['role'] == 'superadmin' ? 'selected' : '' ?>>SuperAdmin</option>
      </select>

     <label>Région :</label>
<select name="region">
  <option value="">-- Sélectionner --</option>
  <?php while ($r = $regions->fetch_assoc()): ?>
    <option value="<?= $r['id_region'] ?>"><?= htmlspecialchars($r['nom_region']) ?></option>
  <?php endwhile; ?>
</select>

<label>Structure :</label>
<select name="structure">
  <option value="">-- Sélectionner --</option>
  <?php while ($s = $structures->fetch_assoc()): ?>
    <option value="<?= $s['id_structure'] ?>"><?= htmlspecialchars($s['nom_structure']) ?></option>
  <?php endwhile; ?>
</select>

<label>Service :</label>
<select name="service">
  <option value="">-- Sélectionner --</option>
  <?php while ($srv = $services->fetch_assoc()): ?>
    <option value="<?= $srv['id_service'] ?>"><?= htmlspecialchars($srv['nom_service']) ?></option>
  <?php endwhile; ?>
</select>

<label>Département :</label>
<select name="departement">
  <option value="">-- Sélectionner --</option>
  <?php while ($d = $departements->fetch_assoc()): ?>
    <option value="<?= $d['id_departement'] ?>"><?= htmlspecialchars($d['nom_departement']) ?></option>
  <?php endwhile; ?>
</select>

      <button type="submit"><i class="fas fa-save"></i> Enregistrer les modifications</button>
    </form>
  </div>
</body>
</html>