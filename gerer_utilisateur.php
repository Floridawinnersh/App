<?php
session_start();

// Vérif accès
if(!isset($_SESSION['id_user']) || $_SESSION['role']!=='Admin' || empty($_SESSION['id_service']) || empty($_SESSION['id_departement'])){
    header("Location: inde.php");
    exit("Accès refusé");
}

$id_departement = $_SESSION['id_departement'];
$id_service = $_SESSION['id_service'];

$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur connexion : ".$conn->connect_error);
mysqli_set_charset($conn,"utf8");

// Récupérer les utilisateurs du département et service
$sql = "SELECT u.id_user, u.username, r.nom_role, s.nom_service, d.nom_departement
        FROM utilisateur u
        LEFT JOIN role r ON u.id_role = r.id_role
        LEFT JOIN service s ON u.id_service = s.id_service
        LEFT JOIN departement d ON u.id_departement = d.id_departement
        WHERE u.id_departement=? AND u.id_service=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii",$id_departement,$id_service);
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Stats par rôle
$stats = [
    "SuperAdmin" => 0,
    "Admin" => 0,
    "User" => 0,
];
foreach($users as $u){
    if(isset($stats[$u['nom_role']])){
        $stats[$u['nom_role']]++;
    }
}
$total_users = count($users);

$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gérer Utilisateurs</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="css/all.min.css">
<style>
body { margin:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }

/* Sidebar */
.sidebar {
    position: fixed; top:0; left:0; width:230px; height:100%; background:#2c3e50; color:#ecf0f1;
    display:flex; flex-direction:column; padding:20px; z-index:1000;
}
.sidebar h2 { text-align:center; margin-bottom:20px; font-size:1.5em; font-weight:bold; }
.sidebar h2 img { width:50px; border-radius:50%; margin-bottom:5px; }
.sidebar a { color:#ecf0f1; text-decoration:none; display:block; margin:10px 0; font-weight:bold; border-radius:6px; padding:8px 10px; transition:0.3s; }
.sidebar a:hover, .sidebar a.active { background:#1abc9c; }

/* Topbar */
.topbar {
    position:fixed; left:230px; right:0; top:0; height:60px; background: #1abc9c;
    display:flex; align-items:center; justify-content:space-between; padding:0 25px; color:white; font-weight:600; z-index:999; box-shadow:0 2px 5px rgba(0,0,0,0.1);
}

/* Content */
.content { margin-left:230px; padding:20px; margin-top:60px; }

/* Cards */
.card { border-radius:12px; box-shadow:0 3px 8px rgba(0,0,0,0.1); text-align:center; font-weight:600; color:white; transition: transform 0.2s; }
.card:hover { transform:translateY(-5px); }

/* Table */
.table-container { background:white; padding:20px; border-radius:12px; box-shadow:0 3px 8px rgba(0,0,0,0.05); margin-top:20px; overflow-x:auto; }
.table thead { background:#1abc9c; color:white; }
.table tbody tr:hover { background:#f1f5f9; }

/* Modal */
.modal-header { background: #1abc9c; color:white; }

/* Responsive */
@media(max-width:768px){
    .content { margin-left:0; padding-top:80px; }
    .topbar { left:0; }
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
            z-index: 999;
        }

        .topbar .profile {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .topbar .profile img {
            width: 47px;
            height: 47px;
            border-radius: 50%;
            object-fit: cover;
            margin-top: 8px;
        }
        .status-indicator {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 15px;
            height: 15px;
            background-color: #4CAF50;
            /* vert */
            border: 2px solid white;
            border-radius: 50%;
            margin-right: 87px;
        }


</style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2><img src="img/S.png" alt="Logo">**SGPIM**</h2>
    
    <a href="admin_departemental.php"><i class="fas fa-chart-line"></i> Dashboard</a>
    <a href="gerer_equipement.php"><i class="fas fa-desktop"></i> Gérer équipements</a>
    <a href="gerer_utilisateurs.php" class="active"><i class="fas fa-users"></i> Gérer utilisateurs</a>
    <a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
</div>

<!-- Topbar -->
 <div class="topbar">
        <span> *Gestion des utilisateurs* </span>
        <div class="profile">
            <img src="img/contacts_8483659.png" alt="Avatar">
             <span class="status-indicator"></span>
            Admin1
        </div>
               

    </div>

<!-- Content -->
<div class="content">
    <!-- Cards statistiques -->
    <div class="row mb-4">
        <div class="col-md-3 mb-2">
            <div class="card bg-danger p-3">
                <h5>Total SuperAdmin</h5>
                <h2><?= $stats['SuperAdmin'] ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-primary p-3">
                <h5>Total Admins</h5>
                <h2><?= $stats['Admin'] ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-success p-3">
                <h5>Total Users</h5>
                <h2><?= $stats['User'] ?></h2>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <div class="card bg-dark p-3">
                <h5>Total Utilisateurs</h5>
                <h2><?= $total_users ?></h2>
            </div>
        </div>
    </div>

    <!-- Recherche -->
    <input type="text" id="search" class="form-control mb-3" placeholder="Rechercher un utilisateur...">

    <!-- Tableau -->
      <button class="btn btn-warning" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
    <div class="table-container">
      
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom d'utilisateur</th>
                    <th>Rôle</th>
                    <th>Service</th>
                    <th>Département</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="userTable">
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?= $u['id_user'] ?></td>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['nom_role']) ?></td>
                    <td><?= htmlspecialchars($u['nom_service']) ?></td>
                    <td><?= htmlspecialchars($u['nom_departement']) ?></td>
                    <td>
                        <button class="btn btn-info btn-sm" 
                                data-bs-toggle="modal" 
                                data-bs-target="#detailModal"
                                data-user='<?= json_encode($u,JSON_HEX_APOS|JSON_HEX_QUOT) ?>'>
                            <i class="fas fa-eye"></i> Détails
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="detailModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Détails Utilisateur</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" id="editForm" action="update_user.php">
        <div class="modal-body">
          <input type="hidden" name="id_user" id="id_user">
          <div class="mb-3">
            <label>Nom d'utilisateur</label>
            <input type="text" name="username" id="username" class="form-control">
          </div>
          <div class="mb-3">
            <label>Password</label>
            <input type="password" name="password" id="password" class="form-control">
          </div>
          <div class="mb-3">
            <label>Rôle</label>
            <input type="text" name="nom_role" id="nom_role" class="form-control">
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-success"><i class="fas fa-save"></i> Modifier</button>
          <a href="#" id="deleteBtn" class="btn btn-danger"><i class="fas fa-trash"></i> Supprimer</a>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Remplir le modal
$('#detailModal').on('show.bs.modal', function(e){
  let button = $(e.relatedTarget);
  let u = button.data('user');
  for(let key in u){
    $('#'+key).val(u[key]);
  }
  $('#deleteBtn').attr('href','delete_user.php?id='+u.id_user);
});

// Recherche
$("#search").on("keyup",function(){
  var value=$(this).val().toLowerCase();
  $("#userTable tr").filter(function(){
    $(this).toggle($(this).text().toLowerCase().indexOf(value)>-1)
  });
});
</script>
</body>
</html>
