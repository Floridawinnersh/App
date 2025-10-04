<?php
session_start();
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'sgpi';

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}



$id_region = intval($_SESSION['id_region']);

// Fonction pour afficher une valeur ou "--"
function afficherOuTiret($valeur) {
    return $valeur !== null ? htmlspecialchars($valeur) : '<span class="null-value">--</span>';
}

// Requête utilisateurs uniquement de la région de l’admin
$sql = "SELECT u.id_user, u.username, r.nom_role, s.nom_structure, sv.nom_service, rg.nom_region, d.nom_departement
        FROM utilisateur u
        LEFT JOIN role r ON u.id_role = r.id_role
        LEFT JOIN structure s ON u.id_structure = s.id_structure
        LEFT JOIN service sv ON u.id_service = sv.id_service
        LEFT JOIN region rg ON u.id_region = rg.id_region
        LEFT JOIN departement d ON u.id_departement = d.id_departement
        WHERE u.id_region = $id_region";

// Filtres optionnels (sauf région car fixée)
if (!empty($_GET['role'])) $sql .= " AND u.id_role = " . intval($_GET['role']);
if (!empty($_GET['structure'])) $sql .= " AND u.id_structure = " . intval($_GET['structure']);
if (!empty($_GET['service'])) $sql .= " AND u.id_service = " . intval($_GET['service']);
if (!empty($_GET['departement'])) $sql .= " AND u.id_departement = " . intval($_GET['departement']);

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>SGPIM - Gestion des Utilisateurs Régionaux</title>
<link rel="stylesheet" href="css/all.min.css">
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background-color: #f5f6fa;
}

/* === SIDEBAR === */
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 230px;
    height: 100%;
    background: #2c3e50;
    color: white;
    display: flex;
    flex-direction: column;
    padding-top: 20px;
    z-index: 1000;
}
.sidebar h2 {
    text-align: center;
    margin-bottom: 20px;
    font-size: 1.4em;
    font-weight: bold;
    
}
.sidebar .menu {
    list-style: none;
    padding: 0;
    margin: 0;
}
.sidebar .menu li {
    margin: 8px 0;
}
.sidebar .menu li a {
    display: flex;
    align-items: center;
    padding: 12px 20px;
    color: #ecf0f1;
    text-decoration: none;
    transition: 0.3s;
}
.sidebar .menu li a:hover,
.sidebar .menu li a.active {
    background: #1abc9c;
    color: white;
     box-shadow: inset 4px 0 0 #ffffffff;
     margin-left: 10px;
     width: 160px;
     height: 40px;
     border-radius: 15px;
     
     
}
.sidebar .menu li a i {
    margin-right: 12px;
}

/* === TOPBAR === */
.topbar {
    position: fixed;
    left: 230px;
    top: 0;
    right: 0;
    height: 60px;
    background: #1abc9c;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 20px;
    color: white;
    font-weight: bold;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    z-index: 999;
}
.topbar .profile {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    position: relative;
}
.topbar .profile img {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}
.status-indicator {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 14px;
    height: 14px;
    background-color: #4CAF50;
    border: 2px solid white;
    border-radius: 50%;
    margin-right: 60px;
}
.main-container {
    margin-left: 230px;
    padding: 80px 20px 20px 20px;
    min-height: calc(100vh - 60px);
}

form {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 15px;
    margin-bottom: 25px;
}
form select, form button {
    padding: 8px 12px;
    font-size: 14px;
    border: 1px solid #ccc;
    border-radius: 5px;
    min-width: 150px;
}
form button {
    background-color: #3498db;
    color: white;
    border: none;
    cursor: pointer;
}
form button:hover {
    background-color: #0056b3;
}

.table-wrapper {
    width: 100%;
    overflow-x: auto;
    background-color: #fff;
    box-shadow: 0 0 10px rgba(0,0,0,0.05);
    border-radius: 5px;
}
table {
    width: 100%;
    border-collapse: collapse;
    min-width: 800px;
}
th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: center;
    white-space: nowrap;
}
th {
    background-color:#7c7b7bff;
    color: white;
}
tr:nth-child(even) {
    background-color: #f2f2f2;
}
a {
    color: #007BFF;
    text-decoration: none;
    font-weight: bold;
}
a:hover {
    text-decoration: underline;
}

.btn-ajouter {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 12px 20px;
  background-color: #28a745;
  color: white;
  text-decoration: none;
  border-radius: 8px;
  font-size: 16px;
  font-weight: bold;
  transition: background-color 0.3s, transform 0.2s;
  margin: 15px;
}
.btn-ajouter:hover {
  background-color: #218838;
  transform: scale(1.03);
}
img{
    width:45px;
    height:45px;
    border-radius: 50%;
}
h1{
    text-align: center;
}
/* Messages */
.alert-success {
    background-color: #d4edda;
    color: #155724;
    padding: 10px;
    margin: 15px auto;
    border: 1px solid #c3e6cb;
    border-radius: 5px;
    text-align: center;
    max-width: 800px;
    font-weight: bold;
    font-size: 16px;
    opacity: 1;
    transition: opacity 1s ease;
}
</style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2 class="logo-title">
    <img src="img/S.png" alt="" class="logo-icon">
    **SGPIM**
   </h2>
    <ul class="menu">
        <li><a href="admin_regional.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="resume_departemental.php"><i class="fas fa-file-alt"></i> Résumé Départemental</a></li>
        <li><a href="equipement_region.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
        <li><a href="User_region.php"  class="active"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
         <li><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Se Déconnecter</a></li>
    </ul>
</div>

<!-- TOPBAR -->
<div class="topbar">
   <strong> Gérer User</strong>
    <div class="profile">
        <div class="avatar-container">
            <img src="img/contacts_8483659.png" alt="Avatar">
            <span class="status-indicator"></span>
        </div>
         Admin
    </div>
</div>

<div class="main-container">
    <?php if (isset($_SESSION['message'])): ?>
<div class="alert-success" id="confirmation-message">
    <?= $_SESSION['message'] ?>
</div>
<?php unset($_SESSION['message']); ?>
<?php endif; ?>

<h1>👥 Gestion des Utilisateurs </h1>

<form method="get">
    <select name="role">
        <option value="">-- Rôle --</option>
        <?php
        $roles = $conn->query("SELECT * FROM role");
        while ($r = $roles->fetch_assoc()):
        ?>
            <option value="<?= $r['id_role'] ?>" <?= ($_GET['role'] ?? '') == $r['id_role'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($r['nom_role']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="structure">
        <option value="">-- Structure --</option>
        <?php
        $structures = $conn->query("SELECT * FROM structure");
        while ($s = $structures->fetch_assoc()):
        ?>
            <option value="<?= $s['id_structure'] ?>" <?= ($_GET['structure'] ?? '') == $s['id_structure'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($s['nom_structure']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="service">
        <option value="">-- Service --</option>
        <?php
        $services = $conn->query("SELECT * FROM service");
        while ($sv = $services->fetch_assoc()):
        ?>
            <option value="<?= $sv['id_service'] ?>" <?= ($_GET['service'] ?? '') == $sv['id_service'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($sv['nom_service']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="departement">
        <option value="">-- Département --</option>
        <?php
        $departements = $conn->query("SELECT * FROM departement WHERE id_region=$id_region");
        while ($d = $departements->fetch_assoc()):
        ?>
            <option value="<?= $d['id_departement'] ?>" <?= ($_GET['departement'] ?? '') == $d['id_departement'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($d['nom_departement']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <button type="submit">🔍 Rechercher</button>
</form>

<a href="utilisateurs.php" class="btn-ajouter">
  <i class="fas fa-user-plus"></i> Ajouter un Utilisateur
</a>

<div class="table-wrapper">
<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Nom d'utilisateur</th>
            <th>Rôle</th>
            <th>Structure</th>
            <th>Service</th>
            <th>Région</th>
            <th>Département</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($result->num_rows > 0): ?>
            <?php while ($user = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $user['id_user'] ?></td>
                <td><?= htmlspecialchars($user['username']) ?></td>
                <td><?= htmlspecialchars($user['nom_role']) ?></td>
                <td><?= afficherOuTiret($user['nom_structure']) ?></td>
                <td><?= afficherOuTiret($user['nom_service']) ?></td>
                <td><?= afficherOuTiret($user['nom_region']) ?></td>
                <td><?= afficherOuTiret($user['nom_departement']) ?></td>
                <td>
                    <a href="edit.php?id=<?= $user['id_user'] ?>">✏️Edit</a> |
                    <a href="DeleteUser.php?id=<?= $user['id_user'] ?>" onclick="return confirm('Supprimer cet utilisateur ?')">🗑️Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr><td colspan="8">Aucun utilisateur trouvé.</td></tr>
        <?php endif; ?>
    </tbody>

</table>
</div>

</div>
<script>
setTimeout(function() {
    const msg = document.getElementById('confirmation-message');
    if (msg) {
        msg.style.transition = "opacity 1s ease";
        msg.style.opacity = 0;
        setTimeout(() => msg.remove(), 1000);
    }
}, 5000);
</script>

</body>
</html>
