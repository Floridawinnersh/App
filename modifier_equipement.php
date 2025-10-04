<?php
session_start();
if (!isset($_SESSION['id_structure'])) {
    header("Location: inde.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

$id_structure = $_SESSION['id_structure'];
$id = intval($_GET['id'] ?? 0);

if (!$id) {
    header("Location: gerer_equipements.php");
    exit;
}

// Récupérer l'équipement
$stmt = $conn->prepare("SELECT * FROM equipement WHERE id_equipement=? AND id_structure=?");
$stmt->bind_param("ii", $id, $id_structure);
$stmt->execute();
$res = $stmt->get_result();
$equip = $res->fetch_assoc();

if (!$equip) {
    die("Équipement introuvable !");
}

// Traitement formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom_equipement'];
    $type = $_POST['type_equipement'];
    $etat = $_POST['etat'];
    $marque = $_POST['marque_equipement'];
    $user = $_POST['utilisateur_equipement'];

    $stmt = $conn->prepare("UPDATE equipement SET nom_equipement=?, type_equipement=?, etat_equipement=?, marque_equipement=?, utilisateur_equipement=? WHERE id_equipement=? AND id_structure=?");
    $stmt->bind_param("sssssss", $nom, $type, $etat, $marque, $user, $id, $id_structure);
    if ($stmt->execute()) {
    // Rediriger vers la liste avec paramètre success
    header("Location: gerer_equipements.php?success=1");
    exit;
}
}

    
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier Équipement</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
body{font-family:'Segoe UI',sans-serif;background:#f4f6f9;padding:20px;}
form{background:#fff;padding:20px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.1);max-width:500px;margin:auto;}
input,select{width:100%;padding:8px;margin-bottom:15px;border-radius:5px;border:1px solid #ccc;}
button{padding:10px 15px;background:#27ae60;color:#fff;border:none;border-radius:5px;cursor:pointer;}
button:hover{background:#2ecc71;}
</style>
</head>
<body>

<h2 style="text-align:center;">Modifier Équipement</h2>
<?php if(isset($error)) echo "<p style='color:red;text-align:center;'>$error</p>"; ?>
<form method="POST">
    <label>Nom équipement:</label>
    <input type="text" name="nom_equipement" value="<?= htmlspecialchars($equip['nom_equipement']) ?>" required>

    <label>Type équipement:</label>
    <input type="text" name="type_equipement" value="<?= htmlspecialchars($equip['type_equipement']) ?>" required>

    <label>État:</label>
    <select name="etat">
        <option value="Actif" <?= $equip['etat_equipement']=='Actif'?'selected':'' ?>>Actif</option>
        <option value="Inactif" <?= $equip['etat_equipement']=='Inactif'?'selected':'' ?>>Inactif</option>
        <option value="en panne" <?= $equip['etat_equipement']=='en panne'?'selected':'' ?>>En panne</option>
    </select>

    <label>Marque:</label>
    <input type="text" name="marque_equipement" value="<?= htmlspecialchars($equip['marque_equipement']) ?>">

    <label>Utilisateur:</label>
    <input type="text" name="utilisateur_equipement" value="<?= htmlspecialchars($equip['utilisateur_equipement']) ?>">

    <button type="submit">Mettre à jour</button>
</form>

</body>
</html>
