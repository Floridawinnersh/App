<?php
// Affiche les erreurs PHP
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['id_user']) || !isset($_SESSION['id_structure'])) {
    die("Erreur : utilisateur non connecté ou structure non définie.");
}

$id_user = $_SESSION['id_user'];
$id_structure = $_SESSION['id_structure'];

// Connexion MySQLi
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur de connexion : " . $conn->connect_error);

$erreurs = [];
$success = "";

// Fonction de validation
function validerChamp($valeur, $nomChamp, $pattern) {
    global $erreurs;
    $valeur_clean = preg_replace('/\s+/', ' ', $valeur); // remplacer séquences d'espaces par 1 espace
    $valeur_trim = trim($valeur_clean);

    if ($valeur_trim === '') {
        $erreurs[] = "Le champ '$nomChamp' ne peut pas être vide ou rempli uniquement d'espaces.";
    } elseif (!preg_match($pattern, $valeur_trim)) {
        $erreurs[] = "Le champ '$nomChamp' contient des caractères non autorisés.";
    }
    return $valeur_trim;
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $regex_general = '/^[\p{L}0-9\s\-\_\.\/\(\)]+$/u'; // lettres, chiffres, espaces, tirets, underscore, point, slash, parenthèses

    $nom_equipement     = validerChamp($_POST['nom_equipement'] ?? '', "Nom de l'équipement", $regex_general);
    $marque             = validerChamp($_POST['marque_equipement'] ?? '', "Marque", $regex_general);
    $serie              = validerChamp($_POST['serie'] ?? '', "Série", $regex_general);
    $numero_serie       = validerChamp($_POST['numero_serie'] ?? '', "Numéro de série", $regex_general);
    $annee              = trim($_POST['annee'] ?? '');
    $commentaire        = validerChamp($_POST['commentaire'] ?? '', "Commentaire", $regex_general);
    $etat               = trim($_POST['etat'] ?? '');
    $site               = validerChamp($_POST['site'] ?? '', "Site", '/^[\p{L}0-9\s\-\_\.\/]+$/u');
    $nom_utilisateur    = validerChamp($_POST['nom_utilisateur'] ?? '', "Nom utilisateur", $regex_general);
    $type_equipement    = validerChamp($_POST['type_equipement'] ?? '', "Type équipement", $regex_general);
    $date_entree = date('Y-m-d'); // date actuelle seulement


    if (empty($erreurs)) {
        $sql = "INSERT INTO equipement (
            nom_equipement, marque_equipement, serie_equipement, numero_serie_equipement,
            id_user, id_structure, id_departement, id_region, id_service,
            annee, commentaire, etat_equipement, site_equipement, utilisateur_equipement, type_equipement, date_entree
        ) VALUES (?, ?, ?, ?, ?, ?, NULL, NULL, NULL, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssssiisssssss",
            $nom_equipement,   // s
            $marque,           // s
            $serie,            // s
            $numero_serie,     // s
            $id_user,          // i
            $id_structure,     // i
            $annee,            // s
            $commentaire,      // s
            $etat,             // s
            $site,             // s
            $nom_utilisateur,  // s
            $type_equipement,   // s
            $date_entree        //s
        );

        if ($stmt->execute()) {
            $success = "✅ Équipement enregistré avec succès !";
        } else {
            $erreurs[] = "Erreur : " . $stmt->error;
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
<title>Ajouter un équipement</title>
<link rel="stylesheet" href="../css/bootstrap.min.css">
<style>
body{background-color:#77d1efff;display:flex;}
.container{border:5px solid black;max-width:1000px;background:white;margin:20px auto;padding:30px;border-radius:5px;box-shadow:5px 5px 5px rgba(1, 239, 1, 0.5);margin-left: 285px;}
h2{text-align:center;margin-bottom:25px; box-sizing: 4px; box-shadow: 3px   5px   7px   green; border: 3px;}
input, select, textarea{margin-bottom:15px;border:2px solid black;width:100%;border-radius:5px;height:30px;}
textarea{height:60px;}
label{font-weight:bold;width:200px;margin-right:10px;}
button{border:5px solid #ccc;color:black;background-color:gray;width:150px;height:35px;border-radius:5px;margin-right:150px;font-weight:bold;}
.error-message,.success-message{position:fixed;top:20px;right:20px;padding:10px 15px;border-radius:5px;z-index:9999;font-size:14px;}
.error-message{background-color:#f8d7da;color:#721c24;border:1px solid #f5c6cb;margin-bottom:10px;}
.success-message{background-color:#d4edda;color:#155724;border:1px solid #c3e6cb;}
</style>
</head>
<body>

<div class="main-content">
<?php if (!empty($erreurs)): ?>
    <?php foreach ($erreurs as $err): ?>
        <div class="error-message">❌ <?= htmlspecialchars($err) ?></div>
    <?php endforeach; ?>
<?php elseif (!empty($success)): ?>
    <div class="success-message"><?= $success ?></div>
<?php endif; ?>

<div class="container">
<h2>Ajouter un équipement</h2>
<form method="POST">
<label>Nom de l'équipement :</label>
<input type="text" name="nom_equipement" required><br>
<label>Marque:</label>
<input type="text" name="marque_equipement" required><br>
<label>Série:</label>
<input type="text" name="serie" required><br>
<label>Numéro de série:</label>
<input type="text" name="numero_serie" required><br>
<label>Type équipement :</label>
<input type="text" name="type_equipement" required><br>
<label>Année:</label>
<input type="date" name="annee" required><br>
<label>Commentaire:</label>
<textarea name="commentaire" required></textarea><br>
<label>Nom de l'utilisateur : </label>
<input type="text" name="nom_utilisateur" required><br>
<label>État:</label>
<select name="etat">
<option value="Actif">Actif</option>
<option value="Inactif">Inactif</option>
<option value="en panne">En panne</option>
</select><br>
<label>Site:</label>
<input type="text" name="site" required><br>
<button type="submit">Enregistrer</button>
<button type="button" onclick="window.location.href='gerer_equipements.php'">Annuler</button>
</form>
</div>
</div>

<script>
setTimeout(() => {
    document.querySelectorAll('.error-message, .success-message').forEach(el => el.remove());
}, 5000);
</script>
</body>
</html>
