<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: inde.php");
    exit;
}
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
/* === Styles généraux === */
body { 
    margin:0; 
    font-family: Arial; 
    background:#f4f6f9; 
    padding-top: 60px; /* pour que le contenu ne soit pas caché par la topbar */
}

/* Sidebar fixe */
.sidebar { 
    position: fixed; 
    top:0; 
    left:0; 
    width:230px; 
    height:100%; 
    background:#2c3e50; 
    color:white; 
    padding-top:20px; 
    z-index: 1000; 
}
.sidebar h2 { text-align:center; margin-bottom:20px; }
.sidebar ul { list-style:none; padding:0; }
.sidebar ul li { margin:10px 0; }
.sidebar ul li a { color:white; text-decoration:none; display:block; padding:12px 20px; }
.sidebar ul li a:hover { background:#1abc9c; }

/* Topbar fixe */
.topbar { 
    position: fixed; 
    top:0; 
    left:230px; 
    right:0; 
    height:60px; 
    background:#1abc9c; 
    color:white; 
    display:flex; 
    align-items:center; 
    justify-content:space-between; 
    padding:0 20px; 
    font-weight:bold; 
    z-index: 999; 
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

/* Main content */
.main { 
    margin-left:230px; 
    padding:20px; 
}

/* Cards */
.cards { 
    display:flex; 
    flex-wrap:wrap; 
    gap:15px; 
    margin-bottom:20px; 
}
.card { 
    flex:1 1 220px; 
    padding:20px; 
    border-radius:10px; 
    box-shadow:0 3px 8px rgba(0,0,0,0.1); 
    text-align:center; 
    color:white; 
    font-weight:bold; 
    font-size:18px;
}

/* Filtres sur la même ligne */
.filter-container { 
    display:flex; 
    flex-wrap:wrap; 
    gap:10px; 
    align-items:center; 
    margin-bottom:20px; 
}

/* Tableau */
.table-container { 
    background:white; 
    padding:20px; 
    border-radius:10px; 
    margin-bottom:20px; 
    overflow-x:auto; /* pour scroll horizontal si table trop large */
}

/* Graphiques */
.chart-container { 
    display:flex; 
    flex-wrap:wrap; 
    gap:20px; 
    margin-top:20px; 
}
.chart-box { 
    background:white; 
    padding:20px; 
    border-radius:10px; 
    flex:1; 
    min-width:300px; 
}

/* Responsive pour petites résolutions */
@media(max-width:768px){
    .cards, .filter-container { flex-direction: column; }
    .topbar { left:0; }
    .main { margin-left:0; padding-top:80px; }
}

.card-total { background:#3498db; }
.card-actifs { background:#1abc9c; }
.card-inactifs { background:#95a5a6; }
.card-panne { background:#e74c3c; }
.chart-container { display:flex; flex-wrap:wrap; gap:20px; margin-top:20px; }
.chart-box { background:white; padding:20px; border-radius:10px; flex:1; min-width:300px; }
.table-container { background:white; padding:20px; border-radius:10px; margin-bottom:20px; }
.filter-container { display:flex; gap:10px; margin-bottom:15px; flex-wrap:wrap; }
</style>
</head>
<body>

<div class="sidebar">
    <h2>SGPIM Région</h2>
    <ul>
        <li><a href="dashboard_region.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
        <li><a href="equipements.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
        <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
    </ul>
</div>

<div class="topbar">
    <span>Dashboard Région - Bonjour <?php echo htmlspecialchars($_SESSION['username']); ?></span>
</div>

<div class="main">
    <!-- Cards -->
    <div class="cards">
        <div class="card card-total"><h4>Total Équipements</h4><p id="total">0</p></div>
        <div class="card card-actifs"><h4>Actifs</h4><p id="actifs">0</p></div>
        <div class="card card-inactifs"><h4>Inactifs</h4><p id="inactifs">0</p></div>
        <div class="card card-panne"><h4>En Panne</h4><p id="en_panne">0</p></div>
    </div>

    <!-- Filtres -->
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

    <!-- Tableau -->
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

    <!-- Graphiques -->
    <div class="chart-container">
        <div class="chart-box"><canvas id="pieChart"></canvas></div>
        <div class="chart-box"><canvas id="barChart"></canvas></div>
    </div>
</div>

<!-- Modal Détails -->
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
    // Labels pour tous les types
    const labels = data.grouped.map(r=>r.type_equipement);
    const actifs = data.grouped.map(r=>r.actifs);
    const inactifs = data.grouped.map(r=>r.inactifs);
    const enPanne = data.grouped.map(r=>r.en_panne);

    // --- Bar Chart : états par type ---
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

    // --- Pie Chart : chaque combinaison type+etat ---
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

            // Mettre à jour les graphiques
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

    // Modal détails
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
