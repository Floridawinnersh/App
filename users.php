<?php
session_start();
$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur : ".$conn->connect_error);

// Vérification connexion
if(!isset($_SESSION['id_user'])){
    header("Location: inde.php");
    exit;
}

$id_user = $_SESSION['id_user'];
$user = $conn->query("SELECT * FROM utilisateur WHERE id_user=$id_user")->fetch_assoc();

// Déterminer la zone et service de l'utilisateur
$zoneType = '';
$zoneName = '';
$serviceName = '';

if($user['id_region'] && $user['id_service']){
    $zoneType = 'region';
    $zoneName = $conn->query("SELECT nom_region FROM region WHERE id_region=".$user['id_region'])->fetch_assoc()['nom_region'];
    $serviceName = $conn->query("SELECT nom_service FROM service WHERE id_service=".$user['id_service'])->fetch_assoc()['nom_service'];
} elseif($user['id_departement'] && $user['id_service']){
    $zoneType = 'departement';
    $zoneName = $conn->query("SELECT nom_departement FROM departement WHERE id_departement=".$user['id_departement'])->fetch_assoc()['nom_departement'];
    $serviceName = $conn->query("SELECT nom_service FROM service WHERE id_service=".$user['id_service'])->fetch_assoc()['nom_service'];
} elseif($user['id_structure']){
    $zoneType = 'structure';
    $zoneName = $conn->query("SELECT nom_structure FROM structure WHERE id_structure=".$user['id_structure'])->fetch_assoc()['nom_structure'];
}

// Ajouter équipement
if(isset($_POST['add_equipement'])){
    $nom = $conn->real_escape_string($_POST['nom_equipement']);
    $type = $conn->real_escape_string($_POST['type_equipement']);
    $etat = $conn->real_escape_string($_POST['etat_equipement']);
    $serie = $conn->real_escape_string($_POST['serie_equipement']);
    $num_serie = $conn->real_escape_string($_POST['numero_serie_equipement']);
    $marque = $conn->real_escape_string($_POST['marque_equipement']);
    $commentaire = $conn->real_escape_string($_POST['commentaire']);
    $annee = $conn->real_escape_string($_POST['annee']);
    $date_entree = $conn->real_escape_string($_POST['date_entree']);
    $utilisateur_eq = $user['username'];

    $id_region = $user['id_region'] ?: "NULL";
    $id_departement = $user['id_departement'] ?: "NULL";
    $id_structure = $user['id_structure'] ?: "NULL";
    $id_service = $user['id_service'] ?: "NULL";

    $sql = "INSERT INTO equipement (nom_equipement,type_equipement,etat_equipement,serie_equipement,numero_serie_equipement,marque_equipement,commentaire,annee,date_entree,id_region,id_departement,id_structure,id_service,utilisateur_equipement)
            VALUES ('$nom','$type','$etat','$serie','$num_serie','$marque','$commentaire','$annee','$date_entree',".($id_region=="NULL"?"NULL":$id_region).",".($id_departement=="NULL"?"NULL":$id_departement).",".($id_structure=="NULL"?"NULL":$id_structure).",".($id_service=="NULL"?"NULL":$id_service).",'$utilisateur_eq')";

    if($conn->query($sql)){
        $_SESSION['message'] = "Équipement ajouté avec succès !";
        header("Location: user.php");
        exit;
    } else {
        $_SESSION['message'] = "Erreur : ".$conn->error;
        header("Location: users.php");
        exit;
    }
}

// Récupération des équipements
$where = [];
if($zoneType=='region') $where[] = "id_region=".$user['id_region']." AND id_service=".$user['id_service'];
if($zoneType=='departement') $where[] = "id_departement=".$user['id_departement']." AND id_service=".$user['id_service'];
if($zoneType=='structure') $where[] = "id_structure=".$user['id_structure'];

$equipements = $conn->query("SELECT * FROM equipement WHERE ".implode(' OR ', $where)." ORDER BY id_equipement DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard Utilisateur</title>
<style>
body { font-family: Arial; margin:0; background:#f4f6f8; }
.topbar { background:#2c3e50; color: #fff; padding:15px 20px; display:flex; justify-content:space-between; align-items:center; position:fixed; width:100%; top:0; z-index:1000;  }
.sidebar { width:220px; background:#34495e; position:fixed; top:60px; bottom:0; color:#fff; padding-top:20px; }
.sidebar a { display:block; color:#fff; text-decoration:none; padding:10px 20px; margin-bottom:5px; border-left:4px solid transparent; }
.sidebar a:hover { background:#3d566e; border-left:4px solid #1abc9c; }
.main { margin-left:220px; padding:80px 20px 20px 20px; }
h2 { color: #2c3e50; margin-top:0; }
table { width:100%; border-collapse:collapse; margin-top:20px; font-size:13px; }
th, td { padding:8px; text-align:center; border:1px solid #ccc; }
th { background:#2c3e50; color:#fff; }
tr:nth-child(even){ background:#f7f7f7; }
.form-container { background:#fff; padding:20px; border-radius:8px; box-shadow:0 2px 5px rgba(0,0,0,0.1); max-width:700px; margin-top:20px; }
input[type=text], input[type=number], select, textarea, input[type=date] { width:100%; padding:8px; margin:6px 0; border:1px solid #ccc; border-radius:4px; }
textarea { resize:vertical; }
button { background:#1abc9c; color:#fff; padding:10px 15px; border:none; border-radius:4px; cursor:pointer; }
button:hover { background:#16a085; }
.message { padding:10px; background:#dff0d8; color:#3c763d; border-radius:4px; margin-bottom:15px; }
</style>
</head>
<body>

<div class="topbar">
    <div>Bienvenue, <?= htmlspecialchars($user['username']) ?> (<?= $zoneType ?> : <?= htmlspecialchars($zoneName) ?> <?= $serviceName ? "- Service: ".htmlspecialchars($serviceName) : "" ?>)</div>
    <div><a href="logout.php" style="color: #fff; text-decoration:none; margin-right: 30px;">Logout</a></div>
</div>

<div class="sidebar">
    <a href="#dashboard">Dashboard</a>
    <a href="#add">Ajouter Équipement</a>
</div>

<div class="main">
    <h2 id="dashboard">Dashboard des équipements</h2>
    <?php if(isset($_SESSION['message'])) { echo "<p class='message'>".$_SESSION['message']."</p>"; unset($_SESSION['message']); } ?>
    <table>
        <tr>
            <th>Nom</th><th>Type</th><th>État</th><th>Série</th><th>Numéro de série</th><th>Marque</th>
            <th>Commentaire</th><th>Année</th><th>Date entrée</th><th>Région</th><th>Département</th>
            <th>Structure</th><th>Service</th><th>Utilisateur</th>
        </tr>
        <?php while($eq = $equipements->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($eq['nom_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['type_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['etat_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['serie_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['numero_serie_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['marque_equipement']) ?></td>
            <td><?= htmlspecialchars($eq['commentaire']) ?></td>
            <td><?= htmlspecialchars($eq['annee']) ?></td>
            <td><?= htmlspecialchars($eq['date_entree']) ?></td>
            <td><?= $eq['id_region'] ? htmlspecialchars($zoneType=='region'?$zoneName:'') : '-' ?></td>
            <td><?= $eq['id_departement'] ? htmlspecialchars($zoneType=='departement'?$zoneName:'') : '-' ?></td>
            <td><?= $eq['id_structure'] ? htmlspecialchars($zoneType=='structure'?$zoneName:'') : '-' ?></td>
            <td><?= $eq['id_service'] ? htmlspecialchars($serviceName) : '-' ?></td>
            <td><?= htmlspecialchars($eq['utilisateur_equipement']) ?></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <div class="form-container" id="add">
        <h2>Ajouter un équipement</h2>
        <form method="post">
            <label>Nom d'équipement</label>
            <input type="text" name="nom_equipement" required>

            <label>Type d'équipement</label>
            <input type="text" name="type_equipement" required>

            <label>État</label>
            <select name="etat_equipement" required>
                <option value="actif">Actif</option>
                <option value="en panne">En panne</option>
                <option value="inactif">Inactif</option>
            </select>

            <label>Série</label>
            <input type="text" name="serie_equipement">

            <label>Numéro de Série</label>
            <input type="text" name="numero_serie_equipement">

            <label>Marque</label>
            <input type="text" name="marque_equipement">

            <label>Commentaire</label>
            <textarea name="commentaire" rows="3"></textarea>

            <label>Année</label>
            <input type="number" name="annee" min="2000" max="2100">

            <label>Date entrée</label>
            <input type="date" name="date_entree">

            <?php if($zoneType=='region' || $zoneType=='departement'): ?>
                <label>Zone</label>
                <input type="text" value="<?= htmlspecialchars($zoneName) ?>" disabled>
                <label>Service</label>
                <input type="text" value="<?= htmlspecialchars($serviceName) ?>" disabled>
            <?php elseif($zoneType=='structure'): ?>
                <label>Structure</label>
                <input type="text" value="<?= htmlspecialchars($zoneName) ?>" disabled>
            <?php endif; ?>

            <button type="submit" name="add_equipement">Ajouter</button>
        </form>
    </div>
</div>

</body>
</html>
