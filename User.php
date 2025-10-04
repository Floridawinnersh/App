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

// Fonction pour afficher une valeur ou "--"
function afficherOuTiret($valeur) {
    return $valeur !== null ? htmlspecialchars($valeur) : '<span class="null-value">--</span>';
}

// Requête avec jointures
$sql = "SELECT u.id_user, u.username, r.nom_role, s.nom_structure, sv.nom_service, rg.nom_region, d.nom_departement
        FROM utilisateur u
        LEFT JOIN role r ON u.id_role = r.id_role
        LEFT JOIN structure s ON u.id_structure = s.id_structure
        LEFT JOIN service sv ON u.id_service = sv.id_service
        LEFT JOIN region rg ON u.id_region = rg.id_region
        LEFT JOIN departement d ON u.id_departement = d.id_departement
        WHERE 1=1";

if (!empty($_GET['role'])) $sql .= " AND u.id_role = " . intval($_GET['role']);
if (!empty($_GET['structure'])) $sql .= " AND u.id_structure = " . intval($_GET['structure']);
if (!empty($_GET['service'])) $sql .= " AND u.id_service = " . intval($_GET['service']);
if (!empty($_GET['region'])) $sql .= " AND u.id_region = " . intval($_GET['region']);
if (!empty($_GET['departement'])) $sql .= " AND u.id_departement = " . intval($_GET['departement']);

$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>SGPIM - Gestion des Utilisateurs</title>
<link rel="stylesheet" href="css/all.min.css">
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background-color: #f5f6fa;
}

/* Sidebar */
 body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f6fa;
        }

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 230px;
            height: 100%;
            background: #2c3e50;
            color: #ecf0f1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding-top: 20px;
            transition: 0.3s;
        }

        .sidebar h2 {
            font-size: 1.6em;
            margin-bottom: 30px;
            font-weight: bold;
        }

        .sidebar ul {
            list-style: none;
            padding: 0;
            width: 100%;
        }

        .sidebar ul li {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
        }

        .sidebar ul li:hover {
            background: #34495e;
        }

        .sidebar ul li.active {
            background: #1abc9c;
            font-weight: bold;
            margin: 0;
            padding: 0;
        }

        .sidebar ul li i {
            margin-right: 12px;
            font-size: 18px;
        }

        .sidebar.collapsed {
            width: 60px;
        }

        .sidebar.collapsed ul li span {
            display: none;
        }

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
            transition: left 0.3s;
        }

        .topbar .profile {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            position: relative;
        }

        .topbar .profile img {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            object-fit: cover;
        }

        .topbar .profile .dropdown {
            display: none;
            position: absolute;
            top: 60px;
            right: 0;
            background: white;
            color: black;
            border-radius: 5px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .topbar .profile:hover .dropdown {
            display: block;
        }

        .topbar .profile .dropdown a {
            display: block;
            padding: 10px 20px;
            text-decoration: none;
            color: black;
        }

        .topbar .profile .dropdown a:hover {
            background: #f1f1f1;
        }

        .topbar .menu-toggle {
            font-size: 22px;
            cursor: pointer;
            display: none;
        }
/* Container principal */
.main-container {
    margin-left: 230px;
    padding: 80px 20px 20px 20px;
    min-height: calc(100vh - 60px);
}

/* Formulaire */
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

/* Tableau responsive */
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
h1{
    text-align: center;
    gap: 16px;
    margin: 50px;
}
.logo-title {
    display: flex;
    align-items: center;
    gap: 10px; /* espace entre le logo et le texte */
    font-size: 24px;
}

.logo-icon {
    width: 50px; /* ajuste selon la taille souhaitée */
    height: auto;
    border-radius: 30px;
}
.menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.menu li {
    margin: 10px 0;
}

.menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 15px;
    background-color: #f0f0f0;
    color: #000000ff;
    text-decoration: none;
    border-radius: 8px;
    transition: background-color 0.3s;
}

.menu a:hover {
    
}

.menu li.active a {
    background-color: #1abc9c;
    color: white;
}
li {
    display: flex;
    align-items: center;
    gap: 8px; /* espace entre l’icône et le texte */
    white-space: nowrap; /* empêche le retour à la ligne */
}
   .avatar-container {
    position: relative;
    display: inline-block;
    margin-left: 800px;
}

.avatar-container img {
    width: 40px; /* ajuste selon ta taille */
    height: 40px;
    border-radius: 50%;
}

.status-indicator {
    position: absolute;
    bottom: 0;
    right: 0;
    width: 10px;
    height: 10px;
    background-color: #4CAF50; /* vert */
    border: 2px solid white;
    border-radius: 50%;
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



        
</style>
</head>
<body>

<!-- Sidebar -->
 <div class="sidebar" id="sidebar">
        <h2 class="logo-title">
    <img src="img/S.png" alt="" class="logo-icon">
    **SGPIM**
   </h2>
        <ul>
          <ul class="menu">
    <li >
        <a href="dashboard.php">
            <i class="fas fa-chart-line"></i>
            <span>Dashboard</span>
        </a>
    </li>
    <li class="active">
        <a href="User.php">
            <i class="fas fa-users"></i>
            <span>Gérer Utilisateurs</span>
        </a>
    </li>
    <li>
        <a href="accueil_profil.php">
            <i class="fas fa-user-circle"></i>
            <span>Profil</span>
        </a>
    </li>
    <li>
        <a href="logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>Déconnexion</span>
        </a>
    </li>
</ul>
    </div>

    <div class="topbar">
        <i class="fas fa-bars menu-toggle" onclick="toggleSidebar()"></i>
       <div class="profile">
    <div class="avatar-container">
        <img src="img/contacts_8483659.png" alt="Avatar">
        <span class="status-indicator"></span>
    </div>
    SuperAdmin
    <div class="dropdown">
        <a href="profil.php">Profil</a>
        <a href="deconnexion.php">Déconnexion</a>
    </div>
</div>
        </div>
    </div>


<div class="main-container">

<?php if (isset($_SESSION['message'])): ?>
<div class="alert-success" id="confirmation-message">
    <?= $_SESSION['message'] ?>
</div>
<?php unset($_SESSION['message']); ?>
<?php endif; ?>

<h1>👥 Gestion des Utilisateurs</h1>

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

    <select name="region">
        <option value="">-- Région --</option>
        <?php
        $regions = $conn->query("SELECT * FROM region");
        while ($rg = $regions->fetch_assoc()):
        ?>
            <option value="<?= $rg['id_region'] ?>" <?= ($_GET['region'] ?? '') == $rg['id_region'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($rg['nom_region']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <select name="departement">
        <option value="">-- Département --</option>
        <?php
        $departements = $conn->query("SELECT * FROM departement");
        while ($d = $departements->fetch_assoc()):
        ?>
            <option value="<?= $d['id_departement'] ?>" <?= ($_GET['departement'] ?? '') == $d['id_departement'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($d['nom_departement']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <button type="submit">🔍 Rechercher</button>
</form>

<a href="utilisateur.php" class="btn-ajouter">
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
                    <a href="EditUser.php?id=<?= $user['id_user'] ?>">✏️Edit</a> |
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
