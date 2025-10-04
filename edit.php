<?php
session_start();
$conn = new mysqli("localhost", "root", "", "sgpi");
$id = $_GET['id'] ?? null;
if (!$id) {
    die("ID utilisateur manquant.");
}

// Récupérer l'utilisateur
$stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_user = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Récupérer les listes
$roles = $conn->query("SELECT * FROM role");
$structures = $conn->query("SELECT * FROM structure");
$services = $conn->query("SELECT * FROM service");
$regions = $conn->query("SELECT * FROM region");
$departements = $conn->query("SELECT * FROM departement");

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $id_role = $_POST['id_role'];
    $id_structure = $_POST['id_structure'] ?: null;
    $id_service = $_POST['id_service'] ?: null;
    $id_region = $_POST['id_region'] ?: null;
    $id_departement = $_POST['id_departement'] ?: null;

    $update = "UPDATE utilisateur SET username=?, id_role=?, id_structure=?, id_service=?, id_region=?, id_departement=? WHERE id_user=?";
    $stmt = $conn->prepare($update);
    $stmt->bind_param("siiiiii", $username, $id_role, $id_structure, $id_service, $id_region, $id_departement, $id);
    $stmt->execute();
    $_SESSION['message'] = "✅ Utilisateur mis à jour avec succès.";
header("Location: User_region.php");
exit();
   
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Utilisateur</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #77d1efff;
            padding: 10px;
        }
        h2 {
            text-align: center;
            color: #000000ff;
            font-weight: bold;
            text-transform: uppercase;
        }
        form {
            max-width: 800px;
            margin: auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        label {
            display: block;
            margin-top: 15px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 8px;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
        button {
            margin-top: 20px;
            padding: 10px 15px;
            background-color: #007BFF;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #0056b3;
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
}

.btn-retour:hover {
    background-color: #5a6268;
}
    </style>
</head>
<body>
    
    <h2>Modifier l'utilisateur</h2>
    <form method="post">
        <label>Nom d'utilisateur:</label>
        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

        <label>Rôle:</label>
        <select name="id_role" required>
            <?php while ($row = $roles->fetch_assoc()): ?>
                <option value="<?= $row['id_role'] ?>" <?= $row['id_role'] == $user['id_role'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nom_role']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Structure:</label>
        <select name="id_structure">
            <option value="">-- Aucun --</option>
            <?php while ($row = $structures->fetch_assoc()): ?>
                <option value="<?= $row['id_structure'] ?>" <?= $row['id_structure'] == $user['id_structure'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nom_structure']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Service:</label>
        <select name="id_service">
            <option value="">-- Aucun --</option>
            <?php while ($row = $services->fetch_assoc()): ?>
                <option value="<?= $row['id_service'] ?>" <?= $row['id_service'] == $user['id_service'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nom_service']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Région:</label>
        <select name="id_region">
            <option value="">-- Aucun --</option>
            <?php while ($row = $regions->fetch_assoc()): ?>
                <option value="<?= $row['id_region'] ?>" <?= $row['id_region'] == $user['id_region'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nom_region']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Département:</label>
        <select name="id_departement">
            <option value="">-- Aucun --</option>
            <?php while ($row = $departements->fetch_assoc()): ?>
                <option value="<?= $row['id_departement'] ?>" <?= $row['id_departement'] == $user['id_departement'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($row['nom_departement']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <button type="submit">💾 Enregistrer</button>
        <a href="User_region.php" class="btn-retour">Annuler</a>
    </form>
    
</body>
</html>