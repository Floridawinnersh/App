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

// Récupération des équipements du département + service
$sql = "SELECT * FROM equipement WHERE id_departement=? AND id_service=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii",$id_departement,$id_service);
$stmt->execute();
$result = $stmt->get_result();
$equipements = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gérer Équipements</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<link rel="stylesheet" href="css/all.min.css">
<style>
body { margin:0; font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#f4f6f9; }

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
    position:fixed; left:230px; right:0; top:0; height:60px; background:#1abc9c;
    display:flex; align-items:center; justify-content:space-between; padding:0 25px; color:white; font-weight:600; z-index:999; box-shadow:0 2px 5px rgba(0,0,0,0.1);
}

/* Content */
.content { margin-left:230px; padding:20px; margin-top:60px; }

/* Table */
.table-container { background:white; padding:20px; border-radius:12px; box-shadow:0 3px 8px rgba(0,0,0,0.05); overflow-x:auto; }
.table thead { background: #1abc9c; color:white; }
.table tbody tr:hover { background: #f1f5f9; }

/* Modal */
.modal-header { background:#1abc9c; color:white; }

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
    <a href="gerer_equipement.php" class="active"><i class="fas fa-desktop"></i> Gérer équipements</a>
    <a href="gerer_utilisateur.php"><i class="fas fa-users"></i> Gérer utilisateurs</a>
    <a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a>
    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
</div>

<!-- Topbar -->
<div class="topbar">
        <span> *Gestion des Equipements* </span>
        <div class="profile">
            <img src="img/contacts_8483659.png" alt="Avatar">
             <span class="status-indicator"></span>
            Admin1
        </div>
               

    </div>


<!-- Content -->
<div class="content">
    <!-- Recherche -->
    <input type="text" id="search" class="form-control mb-3" placeholder="Rechercher un équipement...">

    <!-- Tableau -->
      <button class="btn btn-light" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
    <div class="table-container">
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>État</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody id="equipementTable">
                <?php foreach($equipements as $eq): ?>
                <tr>
                    <td><?= $eq['id_equipement'] ?></td>
                    <td><?= htmlspecialchars($eq['nom_equipement']) ?></td>
                    <td><?= htmlspecialchars($eq['type_equipement']) ?></td>
                    <td><?= htmlspecialchars($eq['etat_equipement']) ?></td>
                    <td>
                        <button class="btn btn-info btn-sm" 
                                data-bs-toggle="modal" 
                                data-bs-target="#detailModal"
                                data-equipment='<?= json_encode($eq,JSON_HEX_APOS|JSON_HEX_QUOT) ?>'>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Détails de l'équipement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form method="post" id="editForm" action="update_equipement.php">
        <div class="modal-body">
          <input type="hidden" name="id_equipement" id="id_equipement">
          <div class="row g-3">
            <div class="col-md-6">
              <label>Nom</label>
              <input type="text" name="nom_equipement" id="nom_equipement" class="form-control">
            </div>
            <div class="col-md-6">
              <label>Type</label>
              <input type="text" name="type_equipement" id="type_equipement" class="form-control">
            </div>
            <div class="col-md-6">
              <label>État</label>
              <select name="etat_equipement" id="etat_equipement" class="form-control">
                <option value="actif">Actif</option>
                <option value="inactif">Inactif</option>
                <option value="en panne">En panne</option>
              </select>
            </div>
            <div class="col-md-6">
              <label>Série</label>
              <input type="text" name="serie_equipement" id="serie_equipement" class="form-control">
            </div>
            <div class="col-md-6">
              <label>Numéro Série</label>
              <input type="text" name="numero_serie_equipement" id="numero_serie_equipement" class="form-control">
            </div>
            <div class="col-md-6">
              <label>Utilisateur</label>
              <input type="text" name="utilisateur_equipement" id="utilisateur_equipement" class="form-control">
            </div>
            <div class="col-md-6">
              <label>Site</label>
              <input type="text" name="site_equipement" id="site_equipement" class="form-control">
            </div>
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
// Remplir le modal avec les données
$('#detailModal').on('show.bs.modal', function(e){
  let button = $(e.relatedTarget);
  let eq = button.data('equipment');
  for(let key in eq){
    $('#'+key).val(eq[key]);
  }
  $('#deleteBtn').attr('href','delete_equipement.php?id='+eq.id_equipement);
});

// Recherche
$("#search").on("keyup",function(){
  var value=$(this).val().toLowerCase();
  $("#equipementTable tr").filter(function(){
    $(this).toggle($(this).text().toLowerCase().indexOf(value)>-1)
  });
});
</script>
</body>
</html>
