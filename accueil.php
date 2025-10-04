<?php
session_start();

// Vérifier si l’utilisateur est connecté
//if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
   // header("Location: inde.php");
   // exit;
//}

// Normaliser le rôle pour éviter les problèmes de casse
$role = strtolower($_SESSION['role']); // clé correcte : 'role'
$type_admin = 'inconnu';

if ($role === 'superadmin') {
    $type_admin = 'superAdmin';
} elseif ($role === 'admin') {
    // Déterminer le type exact d'admin pour les Admin normaux
    if (!empty($_SESSION['id_region']) && !empty($_SESSION['id_service'])) {
        $type_admin = 'regional';
    } elseif (!empty($_SESSION['id_departement']) && !empty($_SESSION['id_service'])) {
        $type_admin = 'departemental';
    } elseif (!empty($_SESSION['id_structure'])) {
        $type_admin = 'structure';
    } else {
        $type_admin = 'inconnu';
    }
} else {
    // Rôle inconnu ou non autorisé
    header("Location: inde.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Profil <?= htmlspecialchars($type_admin) ?></title>
    <link rel="stylesheet" href="css/all.min.css">
    <style>
        body { margin:0; font-family: Arial,sans-serif; background:#f5f6fa; }
        .sidebar { position: fixed; left:0; top:0; width:250px; height:100%; background:#2c3e50; color:#ecf0f1; padding-top:20px; display:flex; flex-direction: column; }
        .sidebar h2 { text-align:center; font-size:1.4em; margin-bottom:20px; font-weight:bold; }
        .menu { list-style:none; padding:0; margin:0; }
        .menu li { margin:8px 0; font-weight: bold; }
        .menu a { display:flex; align-items:center; gap:8px; padding:12px 20px; color:white; text-decoration:none; border-radius:8px; transition:0.3s; }
        .menu a:hover { background:#34495e; }
        .menu li.active a { background:#1abc9c; font-weight:bold; }
        .topbar { position: fixed; left:250px; top:0; right:0; height:60px; background:#1abc9c; display:flex; align-items:center; justify-content:space-between; padding:0 20px; color:white; font-weight:bold; }
        .profile {
  display: flex;
  align-items: center;
  gap: 10px; /* espace entre avatar et nom */
}

.avatar-container {
  position: relative;
  width: 40px;
  height: 40px;
}

.avatar-container img {
  width: 100%;
  height: 100%;
  border-radius: 50%;
}

.status-indicator {
  position: absolute;
  bottom: 0;
  right: 0;
  width: 10px;
  height: 10px;
  background-color: green;
  border-radius: 50%;
  border: 2px solid white;
}

.username {
  font-size: 16px;
  color: #333;
}
        .main-container { margin-left:250px; padding:80px 20px; display:flex; justify-content:center; align-items:center; }
        .container { background:#fff; padding:40px; border-radius:15px; box-shadow:0 0 20px rgba(0,0,0,0.1); text-align:center; width:400px; }
        .container h1 { margin-bottom:30px; color:#333; }
        .btn { display:block; width:100%; padding:15px; margin:15px 0; font-size:16px; font-weight:bold; color:white; background:#1abc9c; border:none; border-radius:8px; text-decoration:none; transition:0.3s; }
        .btn:hover { background:#16a085; }
        .btn-secondary { background:#3498db; }
        .btn-secondary:hover { background:#2980b9; }
        .sidebar h2 img { width:50px; border-radius:50%; margin-bottom:-15px; margin-right: 20px; }

    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2><img src="img/S.png" alt="Logo">**SGPIM**</h2>
    <ul class="menu">
        <?php if($type_admin === 'regional'): ?>
            <li><a href="admin_regional.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="resume_departemental.php"><i class="fas fa-file-alt"></i> Résumé Départemental</a></li>
            <li><a href="equipement_region.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
            <li><a href="User_region.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
            <li class="active"><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        <?php elseif($type_admin === 'departemental'): ?>
            <li><a href="admin_departemental.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="equipement_departement.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
            <li><a href="User_departement.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
                <li class="active"><a href="profil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            
        <?php elseif($type_admin === 'structure'): ?>
            <li><a href="admin_structure.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="gerer_equipements.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
            <li><a href="gerer_utilisateurs.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
             <li class="active"><a href="profil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        <?php elseif($type_admin === 'superAdmin'): ?>
            <li><a href="dashboard.php"><i class="fas fa-chart-line"></i> Dashboard </a></li>
            <li><a href="User.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
             <li class="active"><a href="profil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
            
            
        <?php else: ?>
            <li>⚠️ Type d’admin inconnu</li>
        <?php endif; ?>

       
    </ul>
</div>

<!-- Topbar -->
<div class="topbar">
    <div><?= ucfirst($type_admin) ?> - <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?></div>
   <div class="profile">
  <div class="avatar-container">
    <img src="img/contacts_8483659.png" alt="Avatar">
    <span class="status-indicator"></span>
  </div>
  <div class="username">
    <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
  </div>
</div>
</div>

<!-- Main -->
<div class="main-container">
    <div class="container">
        <h1>Bienvenue <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?> 👋</h1>
        <a href="see.php" class="btn">👁️ Voir mon profil</a>
        <a href="profil.php" class="btn btn-secondary">✏️ Modifier mon profil</a>
    </div>
</div>

</body>
</html>
