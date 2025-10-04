<?php
session_start();

// Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id_user'])) {
    header("Location: inde.php");
    exit;
}

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}
mysqli_set_charset($conn, "utf8");

// Récupération des infos utilisateur
$id_user = $_SESSION['id_user'];
$stmt = $conn->prepare("SELECT u.username, r.nom_role FROM utilisateur u JOIN role r ON u.id_role = r.id_role WHERE u.id_user = ?");
$stmt->bind_param("i", $id_user);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$photo = !empty($user['photo']) ? "uploads/" . $user['photo'] : "uploads/default.png";
$username = $user['username'] ?? "Utilisateur";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard Région</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="css/all.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<style>
/* === RESET & GLOBAL === */
body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    padding-top: 60px;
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
     width: 180px;
     height: 60px;
     border-radius: 20px;
     
     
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

/* === MAIN CONTENT === */
.main {
    margin-left: 230px;
    padding: 20px;
}

/* === CARDS === */
.cards {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}
.card {
    flex: 1 1 220px;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 8px rgba(0,0,0,0.1);
    text-align: center;
    color: white;
    font-weight: bold;
    font-size: 18px;
}
.card-total { background: linear-gradient(135deg,#2f80ed,#56ccf2); }
.card-actifs { background: linear-gradient(135deg,#16a34a,#4ade80); }
.card-inactifs { background: linear-gradient(135deg,#6b7280,#9ca3af); }
.card-panne { background: linear-gradient(135deg,#d63447,#ff7b7b); }


/* === FILTERS === */
.filter-container {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    margin-bottom: 20px;
}

/* === TABLE === */
.table-container {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    overflow-x: auto;
}

/* === CHARTS === */
.chart-container {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-top: 20px;
}
.chart-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    flex: 1;
    min-width: 300px;
}

/* === RESPONSIVE === */
@media(max-width:768px){
    .cards, .filter-container { flex-direction: column; }
    .topbar { left: 0; }
    .main { margin-left: 0; padding-top: 80px; }
}

.logo-icon {
    width: 50px; /* ajuste selon la taille souhaitée */
    height: auto;
    border-radius: 30px;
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
        <li><a href="admin_regional.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="resume_departemental.php"><i class="fas fa-file-alt"></i> Résumé Départemental</a></li>
        <li><a href="equipement_region.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
        <li><a href="User_region.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
         <li><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Se Déconnecter</a></li>
    </ul>
</div>

<!-- TOPBAR -->
<div class="topbar">
    <span>Dashboard Région - Bonjour <?php echo htmlspecialchars($user['username']); ?></span>
    <div class="profile">
        <div class="avatar-container">
            <img src="img/contacts_8483659.png" alt="Avatar">
            <span class="status-indicator"></span>
        </div>
         Admin
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <!-- CARDS -->
    <div class="cards">
       <div class="card card-total"><h4>Total Équipements</h4><p id="total">0</p></div>
<div class="card card-actifs"><h4>Actifs</h4><p id="actifs">0</p></div>
<div class="card card-inactifs"><h4>Inactifs</h4><p id="inactifs">0</p></div>
<div class="card card-panne"><h4>En Panne</h4><p id="en_panne">0</p></div>

    </div>

    <!-- FILTRES -->
    <div class="filter-container">
        <select id="filterEtat" class="form-select w-auto">
            <option value="">Tous les états</option>
            <option value="actif">Actif</option>
            <option value="inactif">Inactif</option>
            <option value="en panne">En Panne</option>
        </select>
        <select id="filterType" class="form-select w-auto"><option value="">Tous les types</option></select>
        <select id="filterService" class="form-select w-auto"><option value="">Tous les services</option></select>
        <button class="btn btn-primary" id="applyFilters">Filtrer</button>
    </div>

    <!-- TABLEAU -->
    <div class="table-container">
        <h4>Équipements par Type</h4>
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Total</th>
                    <th>Actifs</th>
                    <th>Inactifs</th>
                    <th>En Panne</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="equipementsTable"></tbody>
        </table>
    </div>

    <!-- GRAPHIQUES -->
    <div class="chart-container">
        <div class="chart-box"><canvas id="pieChart"></canvas></div>
        <div class="chart-box"><canvas id="barChart"></canvas></div>
    </div>
</div>

<!-- MODAL DETAILS -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="detailsModalLabel">Détails des équipements</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <table class="table table-bordered table-striped">
          <thead>
            <tr>
              <th>Nom</th>
              <th>Type</th>
              <th>État</th>
              <th>Structure</th>
              <th>Service</th>
              <th>Region</th>
              <th>Département</th>
            </tr>
          </thead>
          <tbody id="detailsTable"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
let pieChart, barChart;

// Charger les options de filtres
function loadFilters() {
    $.ajax({
        url: "fetch_filters.php",
        type: "POST",
        dataType: "json",
        success: function(data){
            let typeOptions = '<option value="">Tous les types</option>';
            data.types.forEach(t=>typeOptions += `<option value="${t}">${t}</option>`);
            $('#filterType').html(typeOptions);

            let serviceOptions = '<option value="">Tous les services</option>';
            data.services.forEach(s=>serviceOptions += `<option value="${s}">${s}</option>`);
            $('#filterService').html(serviceOptions);
        }
    });
}

// Mettre à jour les graphiques par type et état
function updateCharts(data){
    const labels = data.grouped.map(r=>r.type_equipement);
    const actifs = data.grouped.map(r=>r.actifs);
    const inactifs = data.grouped.map(r=>r.inactifs);
    const enPanne = data.grouped.map(r=>r.en_panne);

    const barData = {
        labels: labels,
        datasets: [
            { label: 'Actifs', data: actifs, backgroundColor: '#1abc9c' },
            { label: 'Inactifs', data: inactifs, backgroundColor: '#95a5a6' },
            { label: 'En Panne', data: enPanne, backgroundColor: '#e74c3c' }
        ]
    };
    if(barChart) barChart.destroy();
    barChart = new Chart(document.getElementById('barChart'),{
        type:'bar',
        data: barData,
        options:{
            responsive:true,
            plugins:{ legend:{ position:'top' } },
            scales:{ y:{ beginAtZero:true, stepSize:1 } }
        }
    });

    const pieLabels = [];
    const pieDataValues = [];
    const pieColors = [];
    data.grouped.forEach(r=>{
        if(r.actifs>0){ pieLabels.push(r.type_equipement+' (Actif)'); pieDataValues.push(r.actifs); pieColors.push('#1abc9c'); }
        if(r.inactifs>0){ pieLabels.push(r.type_equipement+' (Inactif)'); pieDataValues.push(r.inactifs); pieColors.push('#95a5a6'); }
        if(r.en_panne>0){ pieLabels.push(r.type_equipement+' (En Panne)'); pieDataValues.push(r.en_panne); pieColors.push('#e74c3c'); }
    });
    if(pieChart) pieChart.destroy();
    pieChart = new Chart(document.getElementById('pieChart'),{
        type:'pie',
        data:{
            labels: pieLabels,
            datasets:[{ data: pieDataValues, backgroundColor: pieColors }]
        },
        options:{
            responsive:true,
            plugins:{ legend:{ position:'right' } }
        }
    });
}

// Charger le dashboard avec filtres
function fetchDashboardData(etat='', type='', service=''){
    $.ajax({
        url: "fetch_data.php",
        type: "POST",
        data: {etat, type, service},
        dataType: "json",
        success: function(data){
           $("#total").text(data.total);
$("#actifs").text(data.actifs);
$("#inactifs").text(data.inactifs);
$("#en_panne").text(data.en_panne);


            let rows = '';
            data.grouped.forEach(function(row){
                const safeType = row.type_equipement.replace(/'/g,"\\'").replace(/"/g,'&quot;');
                rows += `<tr>
                    <td>${row.type_equipement}</td>
                    <td>${row.total}</td>
                    <td>${row.actifs}</td>
                    <td>${row.inactifs}</td>
                    <td>${row.en_panne}</td>
                    <td><button class="btn btn-info btn-sm details-btn" data-type="${safeType}">Détails</button></td>
                </tr>`;
            });
            $("#equipementsTable").html(rows);

            updateCharts(data);
        }
    });
}

$(document).ready(function(){
    loadFilters();
    fetchDashboardData();

    $('#applyFilters').click(function(){
        const etat = $('#filterEtat').val();
        const type = $('#filterType').val();
        const service = $('#filterService').val();
        fetchDashboardData(etat, type, service);
    });

    $(document).on('click', '.details-btn', function(){
        const type = $(this).data('type');
        const etat = $('#filterEtat').val();
        const service = $('#filterService').val();
        $.ajax({
            url: "fetch_details.php",
            type: "POST",
            data: { type_equipement: type, etat, service },
            dataType: "json",
            success: function(data){
                let rows = '';
                data.forEach(function(eq){
                    rows += `<tr>
                        <td>${eq.nom_equipement}</td>
                        <td>${eq.type_equipement}</td>
                        <td>${eq.etat_equipement}</td>
                        <td>${eq.structure}</td>
                        <td>${eq.service}</td>
                        <td>${eq.region}</td>
                        <td>${eq.departement}</td>
                    </tr>`;
                });
                $("#detailsTable").html(rows);
                const myModal = new bootstrap.Modal(document.getElementById('detailsModal'));
                myModal.show();
            }
        });
    });
});
</script>
</body>
</html>
