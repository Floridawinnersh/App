<?php
session_start();
if (!isset($_SESSION['id_region'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}
$conn->set_charset("utf8");

$id_region = (int) $_SESSION['id_region'];

// Récupérer le nom de la région courante (peu importe si null dans la table équipement)
$resReg = $conn->query("SELECT nom_region FROM region WHERE id_region = $id_region");
$region = ($resReg && $resReg->num_rows) ? $resReg->fetch_assoc()['nom_region'] : "Région inconnue";

// Listes utilisées dans le formulaire (on récupère tout et on filtrera côté UI si besoin)
$regions = $conn->query("SELECT id_region, nom_region FROM region")->fetch_all(MYSQLI_ASSOC);
$departements = $conn->query("SELECT id_departement, nom_departement, id_region FROM departement")->fetch_all(MYSQLI_ASSOC);
$services_all = $conn->query("SELECT id_service, nom_service, id_region, id_departement FROM service")->fetch_all(MYSQLI_ASSOC);
$structures = $conn->query("SELECT id_structure, nom_structure FROM structure")->fetch_all(MYSQLI_ASSOC);

// Types distincts présents pour la région (pour le filtre)
$types = $conn->query("SELECT DISTINCT type_equipement FROM equipement WHERE id_region = $id_region")->fetch_all(MYSQLI_ASSOC);

// Récupérer les équipements régionaux (pas départementaux) — on joint region/departement/structure/service pour affichage (peuvent être NULL)
$sqlEquip = "
   SELECT e.id_equipement,
          e.nom_equipement,
          e.etat_equipement,
          e.type_equipement,
          e.marque_equipement,
          COALESCE(e.utilisateur_equipement, '') AS utilisateur_equipement,
          COALESCE(e.numero_serie_equipement,  '') AS numero_serie_equipement,
          COALESCE(e.serie_equipement, '') AS serie_equipement,
          e.annee,
          e.date_entree,
          e.site_equipement,
          COALESCE(e.etat_equipement,  '') AS etat,
          COALESCE(e.commentaire, '') AS commentaire,
          s.id_service, s.nom_service,
          st.id_structure, st.nom_structure,
          r.id_region, r.nom_region,
          d.id_departement, d.nom_departement
   FROM equipement e
   LEFT JOIN service s   ON e.id_service   = s.id_service
   LEFT JOIN structure st ON e.id_structure = st.id_structure
   LEFT JOIN region r    ON e.id_region    = r.id_region
   LEFT JOIN departement d ON e.id_departement = d.id_departement
   WHERE e.id_region = $id_region
     AND (e.id_departement IS NULL OR e.id_departement = 0)
   ORDER BY e.date_entree DESC, e.nom_equipement ASC
";
$resEquip = $conn->query($sqlEquip);
$equipements = $resEquip ? $resEquip->fetch_all(MYSQLI_ASSOC) : [];


$erreurs = [];
$currentYear = date('Y');

// Vérification de l'année
if (!isset($_POST['annee']) || $_POST['annee'] != $currentYear) {
    $erreurs[] = "L'année doit être celle en cours : $currentYear.";
}

// Traitement si aucune erreur
if (empty($erreurs)) {
    $annee = (int)$_POST['annee'];
    // ... Enregistrement dans la base de données
    echo "<div class='alert alert-success'>✅ Année enregistrée avec succès : $annee</div>";
} else {
    foreach ($erreurs as $e) {
        echo "<div class='alert alert-danger'>❌ $e</div>";
    }
}


?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion des Équipements - Région <?= htmlspecialchars($region) ?></title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/all.min.css">

  <style>
   /* BODY & FONTS */
body {
    font-family: 'Inter', sans-serif;
    background: #f5f6fa;
    color: #333;
}

/* MAIN CONTAINER */
.container-main {
    margin-left: 240px;
    padding: 30px;
}

/* CARDS */
.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    margin-top: 50px;
    
}
.card-header {
    font-weight: 700;
    font-size: 1.05rem;
    background: #00b4d8;
    color: #fff;
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
}

/* TABLE */
.table thead th {
    vertical-align: middle;
    background: #f1f5f9;
    color: #495057;
    font-weight: 600;
    border-bottom: 2px solid #dee2e6;
}
.table tbody tr:hover {
    background: #f1f9ff;
    transition: background 0.2s ease;
}
.actions button {
    margin-right: 6px;
    border-radius: 6px;
    font-size: 0.85rem;
}

/* BUTTONS */
.btn-success { background: #00b4d8; border-color: #00b4d8; }
.btn-success:hover { background: #0096c7; border-color: #0096c7; }
.btn-primary { background: #0077b6; border-color: #0077b6; }
.btn-primary:hover { background: #023e8a; border-color: #023e8a; }
.btn-warning { background: #f0a500; border-color: #f0a500; color:#fff; }
.btn-warning:hover { background: #ffba08; border-color: #ffba08; color:#fff; }
.btn-danger { background: #d90429; border-color: #d90429; }
.btn-danger:hover { background: #9d0208; border-color: #9d0208; }

/* FORM CONTROLS */
.form-control, .form-select {
    border-radius: 8px;
    border: 1px solid #cfd8dc;
    transition: border 0.2s, box-shadow 0.2s;
}
.form-control:focus, .form-select:focus {
    border-color: #00b4d8;
    box-shadow: 0 0 0 0.2rem rgba(0,180,216,0.25);
}

/* MODAL */
.modal-header {
    background: #00b4d8;
    color: #fff;
    font-weight: 600;
}
.modal-content {
    border-radius: 12px;
}

/* RESPONSIVE */
@media(max-width: 768px){
    .sidebar { width: 100%; height: auto; position: relative; }
    .topbar, .container-main { margin-left: 0; }
}
img{
  width: 50px;
  height: 50px;
  border-radius: 50%;
  margin-left: 3px;
}
h2{
  font-size: 25px;
  font-weight: bold;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
  
}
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
     width: 180px;
     height: 60px;
     border-radius: 15px;
     
     
}
.sidebar .menu li a i {
    margin-right: 12px;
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

  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2 class="logo-title">
    <img src="img/S.png" alt="" class="logo-icon">
    **SGPIM**
   </h2>
    <ul class="menu">
        <li><a href="admin_regional.php" ><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="resume_departemental.php"><i class="fas fa-file-alt"></i> Résumé Départemental</a></li>
        <li><a href="equipement_region.php" class="active"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
        <li><a href="User_region.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
         <li><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Se Déconnecter</a></li>
    </ul>
</div>

<!-- Topbar -->
<div class="topbar">
  <div><strong>Gestion des Équipements</strong> — Région <?= htmlspecialchars($region) ?></div>
   
    <div class="profile">
        <div class="avatar-container">
            <img src="img/contacts_8483659.png" alt="Avatar">
            <span class="status-indicator"></span>
        </div>
         Admin
    </div>
</div>

<!-- Contenu principal -->
<div class="container-main">

  <!-- Filtres -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header">Filtres</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <label class="form-label">Type</label>
          <select id="filterType" class="form-select">
            <option value="">Tous</option>
            <?php foreach ($types as $t): ?>
              <option value="<?= htmlspecialchars($t['type_equipement']) ?>"><?= htmlspecialchars($t['type_equipement']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">État</label>
          <select id="filterEtat" class="form-select">
            <option value="">Tous</option>

            <option value="actif">Actif</option>

            <option value="inactif">Inactif</option>
            <option value="en panne">En panne</option>
           
          </select>
        </div>

        <div class="col-md-3">
          <label class="form-label">Service</label>
          <select id="filterService" class="form-select">
            <option value="">Tous</option>
            <?php foreach ($services_all as $s): ?>
              <option value="<?= htmlspecialchars($s['nom_service']) ?>"><?= htmlspecialchars($s['nom_service']) ?><?= $s['id_region'] == $id_region ? ' (region)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3 d-flex align-items-end">
          <button id="clearFilters" class="btn btn-outline-secondary me-2">Réinitialiser</button>
          <button id="refreshBtn" class="btn btn-primary">Actualiser</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Tableau des équipements -->
  <div class="card mb-4 shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Liste des Équipements Régionaux</span>
      <div>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">+ Ajouter</button>
      </div>
    </div>

    <div class="card-body">
      <div class="table-responsive">
        <table id="equipementsTable" class="table table-striped table-bordered align-middle">
          <thead>
            <tr>
              <th>Nom</th>
              <th>Type</th>
              <th>Marque</th>
              <th>Utilisateur</th>
              <th>N° Série</th>
              <th>Série</th>
              <th>Année</th>
              <th>Date entrée</th>
              <th>Service</th>
              <th>Structure</th>
              <th>Site</th>
              <th>État</th>
              <th>Région</th>
              <th>Département</th>
              <th>Commentaire</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($equipements as $eq): ?>
              <tr>
                <td><?= htmlspecialchars($eq['nom_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['type_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['marque_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['utilisateur_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['numero_serie_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['serie_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['annee'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['date_entree'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['nom_service'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['nom_structure'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['site_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['etat_equipement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['nom_region'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['nom_departement'] ?? '-') ?></td>
                <td><?= htmlspecialchars($eq['commentaire'] ?? '-') ?></td>
                <td class="actions">
                 
                  <button class="btn btn-warning btn-sm btn-edit" data-id="<?= (int)$eq['id_equipement'] ?>">Edit</button>
                  <button class="btn btn-danger btn-sm btn-delete" data-id="<?= (int)$eq['id_equipement'] ?>">Delete</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div> <!-- container-main -->

<!-- Modal Ajouter / Édition -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form method="post" action="save_equipement_region.php" class="modal-content" id="equipForm">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Ajouter un Équipement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" name="id_equipement" value="">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nom de l'équipement</label>
            <input type="text" name="nom_equipement" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Type équipement</label>
            <input type="text" name="type_equipement" class="form-control" required>
          </div>

          <div class="col-md-6">
            <label class="form-label">Marque</label>
            <input type="text" name="marque_equipement" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Utilisateur / Nom utilisateur</label>
            <input type="text" name="utilisateur_equipement" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Numéro de série</label>
            <input type="text" name="numero_serie_equipement" class="form-control">
          </div>

          <div class="col-md-6">
            <label class="form-label">Série</label>
            <input type="text" name="serie_equipement" class="form-control">
          </div>
       
          
          <?php $currentYear = date('Y'); ?>

<div class="col-md-4">
  <label class="form-label">Année <span style="color:red">*</span></label>
  <input type="number" name="annee" class="form-control"
         placeholder="ex: <?= $currentYear ?>"
         value="<?= $currentYear ?>"
         min="<?= $currentYear ?>" max="<?= $currentYear ?>" required>
</div>
         <?php $today = date('Y-m-d'); ?>

<div class="col-md-4">
  <label class="form-label">Date d'entrée</label>
  <input type="date" name="date_entree" class="form-control"
         min="<?= $today ?>" max="<?= $today ?>">
</div>

          <div class="col-md-4">
            <label class="form-label">Site</label>
            <input type="text" name="site_equipement" class="form-control">
          </div>

         <div class="col-md-6">
    <label class="form-label">Région</label>
    <select name="id_region" class="form-select" readonly required>
        <option value="<?= $id_region ?>" selected>
            <?= htmlspecialchars($region) ?>
        </option>
    </select>
</div>


         

          <div class="col-md-6">
            <label class="form-label">Service </label>
            <select name="id_service" class="form-select" required>
              <option value="">-- Aucune --</option>
              <?php foreach ($services_all as $s): ?>
                <option value="<?= (int)$s['id_service'] ?>"><?= htmlspecialchars($s['nom_service']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

         

            <div class="col-md-6">
            <label class="form-label">État</label>
            <select name="etat" class="form-select" required>
              <option value="">-- Choisir --</option>
              <option value="Actif">Actif</option>
              <option value="Inactif">Inactif</option>
              <option value="en panne">En panne</option>
            </select>
          </div>

          <div class="col-md-6">
            <label class="form-label">Commentaire</label>
            <input type="text" name="commentaire" class="form-control">
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-success">Enregistrer</button>
      </div>
    </form>
  </div>
</div>


<!-- Modal Modifier -->
<div class="modal fade" id="editModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form method="post" action="save_equipement_region.php" class="modal-content" id="editForm">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title">Modifier un Équipement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id_equipement" id="edit_id">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nom de l'équipement</label>
            <input type="text" name="nom_equipement" id="edit_nom" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Type équipement</label>
            <input type="text" name="type_equipement" id="edit_type" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Marque</label>
            <input type="text" name="marque_equipement" id="edit_marque" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Utilisateur</label>
            <input type="text" name="utilisateur_equipement" id="edit_utilisateur" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">N° Série</label>
            <input type="text" name="numero_serie_equipement" id="edit_numero_serie" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">Série</label>
            <input type="text" name="serie_equipement" id="edit_serie" class="form-control">
          </div>
           <?php $currentYear = date('Y'); ?>

<div class="col-md-4">
  <label class="form-label">Année <span style="color:red">*</span></label>
  <input type="number" name="annee" class="form-control"
         placeholder="ex: <?= $currentYear ?>"
         value="<?= $currentYear ?>"
         min="<?= $currentYear ?>" max="<?= $currentYear ?>" required>
</div>
         <?php $today = date('Y-m-d'); ?>

<div class="col-md-4">
  <label class="form-label">Date d'entrée</label>
  <input type="date" name="date_entree" class="form-control"
         min="<?= $today ?>" max="<?= $today ?>">
</div>
          <div class="col-md-4">
            <label class="form-label">Site</label>
            <input type="text" name="site_equipement" id="edit_site" class="form-control">
          </div>
          <div class="col-md-6">
            <label class="form-label">État</label>
            <select name="etat" id="edit_etat" class="form-select">
              <option value="Actif">Actif</option>
              <option value="Inactif">Inactif</option>
              <option value="En panne">En panne</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Commentaire</label>
            <input type="text" name="commentaire" id="edit_commentaire" class="form-control">
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-warning">Mettre à jour</button>
      </div>
    </form>
  </div>
</div>


<!-- Détails Modal (simple) -->
<div class="modal fade" id="detailsModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Détails Équipement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="detailsBody">
        <!-- Contenu injecté par JS -->
      </div>
      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
      </div>
    </div>
  </div>
</div>

<!-- libs -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

<script>
$(document).ready(function(){
  var table = $('#equipementsTable').DataTable({
    paging: true,
    pageLength: 15,
    lengthChange: false,
    info: true,
    columnDefs: [
      { orderable: false, targets: -1 } // actions non triables
    ]
  });

  // Filtres dynamiques (Type, Etat, Service)
  $('#filterType').on('change', function(){
    table.column(1).search(this.value).draw();
  });
  $('#filterEtat').on('change', function(){
    table.column(11).search(this.value).draw();
  });
  $('#filterService').on('change', function(){
    table.column(8).search(this.value).draw();
  });

  $('#clearFilters').on('click', function(){
    $('#filterType, #filterEtat, #filterService').val('');
    table.search('').columns().search('').draw();
  });

  $('#refreshBtn').on('click', function(){ location.reload(); });

  // Détails (affiche les données de la ligne dans modal)
  $(document).on('click', '.btn-details', function(){
    var tr = $(this).closest('tr');
    var rowData = table.row(tr).data();
    // rowData is array of cell values in displayed order
    var html = '<dl class="row">';
    html += '<dt class="col-sm-4">Nom</dt><dd class="col-sm-8">'+ escapeHtml(rowData[0]) +'</dd>';
    html += '<dt class="col-sm-4">Type</dt><dd class="col-sm-8">'+ escapeHtml(rowData[1]) +'</dd>';
    html += '<dt class="col-sm-4">Marque</dt><dd class="col-sm-8">'+ escapeHtml(rowData[2]) +'</dd>';
    html += '<dt class="col-sm-4">Utilisateur</dt><dd class="col-sm-8">'+ escapeHtml(rowData[3]) +'</dd>';
    html += '<dt class="col-sm-4">N° Série</dt><dd class="col-sm-8">'+ escapeHtml(rowData[4]) +'</dd>';
    html += '<dt class="col-sm-4">Série</dt><dd class="col-sm-8">'+ escapeHtml(rowData[5]) +'</dd>';
    html += '<dt class="col-sm-4">Année</dt><dd class="col-sm-8">'+ escapeHtml(rowData[6]) +'</dd>';
    html += '<dt class="col-sm-4">Date entrée</dt><dd class="col-sm-8">'+ escapeHtml(rowData[7]) +'</dd>';
    html += '<dt class="col-sm-4">Service</dt><dd class="col-sm-8">'+ escapeHtml(rowData[8]) +'</dd>';
    html += '<dt class="col-sm-4">Structure</dt><dd class="col-sm-8">'+ escapeHtml(rowData[9]) +'</dd>';
    html += '<dt class="col-sm-4">Site</dt><dd class="col-sm-8">'+ escapeHtml(rowData[10]) +'</dd>';
    html += '<dt class="col-sm-4">État</dt><dd class="col-sm-8">'+ escapeHtml(rowData[11]) +'</dd>';
    html += '<dt class="col-sm-4">Région</dt><dd class="col-sm-8">'+ escapeHtml(rowData[12]) +'</dd>';
    html += '<dt class="col-sm-4">Département</dt><dd class="col-sm-8">'+ escapeHtml(rowData[13]) +'</dd>';
    html += '<dt class="col-sm-4">Commentaire</dt><dd class="col-sm-8">'+ escapeHtml(rowData[14]) +'</dd>';
    html += '</dl>';
    $('#detailsBody').html(html);
    var modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    modal.show();
  });

  // Placeholder handlers for edit/delete (to be implemented server-side)
  $(document).on('click', '.btn-edit', function(){
    let id = $(this).data('id');

    // Récupérer la ligne du tableau
    let row = $(this).closest('tr');

    // Remplir le formulaire
    $("input[name='id_equipement']").val(id);
    $("input[name='nom_equipement']").val(row.find("td:eq(0)").text());
    $("input[name='type_equipement']").val(row.find("td:eq(1)").text());
    $("input[name='marque_equipement']").val(row.find("td:eq(2)").text());
    $("input[name='utilisateur_equipement']").val(row.find("td:eq(3)").text());
    $("input[name='numero_serie_equipement']").val(row.find("td:eq(4)").text());
    $("input[name='serie_equipement']").val(row.find("td:eq(5)").text());
    $("input[name='annee']").val(row.find("td:eq(6)").text());
    $("input[name='date_entree']").val(row.find("td:eq(7)").text());
    $("input[name='site_equipement']").val(row.find("td:eq(8)").text());
    $("select[name='etat_equipement']").val(row.find("td:eq(9)").text());
    $("textarea[name='commentaire']").val(row.find("td:eq(10)").text());

    // Modifier le bouton du formulaire
    $("button[name='add_equipement']").text("Mettre à jour");
});

  // DELETE
$(document).on('click', '.btn-delete', function(){
    if (!confirm('Confirmez la suppression de cet équipement ?')) return;

    var id = $(this).data('id');

    $.post('delete_equipement_region.php', { id: id }, function(resp){
        if (resp.success) {
            alert("Équipement supprimé !");
            location.reload();
        } else {
            alert("Erreur : " + resp.error);
        }
    }, 'json');
});


  // small helper
  function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    return String(text)
      .replace(/&/g, "&amp;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#039;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;");
  }
});
</script>
<script>
$(document).on('click', '.btn-edit', function(){
    let row = $(this).closest('tr').find('td');
    let id = $(this).data('id');

    $("#edit_id").val(id);
    $("#edit_nom").val(row.eq(0).text());
    $("#edit_type").val(row.eq(1).text());
    $("#edit_marque").val(row.eq(2).text());
    $("#edit_utilisateur").val(row.eq(3).text());
    $("#edit_numero_serie").val(row.eq(4).text());
    $("#edit_serie").val(row.eq(5).text());
    $("#edit_annee").val(row.eq(6).text());
    $("#edit_date_entree").val(row.eq(7).text());
    $("#edit_site").val(row.eq(10).text());
    $("#edit_etat").val(row.eq(11).text());
    $("#edit_commentaire").val(row.eq(14).text());

    $("#editModal").modal("show");
});


</script>

</body>
</html>
