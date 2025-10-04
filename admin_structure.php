<?php
session_start();
if (!isset($_SESSION['id_structure'])) {
    header("Location: inde.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur de connexion : " . $conn->connect_error);

$id_structure = intval($_SESSION['id_structure']);

// Infos structure
$stmt = $conn->prepare("SELECT nom_structure FROM structure WHERE id_structure=?");
$stmt->bind_param("i", $id_structure);
$stmt->execute();
$result = $stmt->get_result();
$structure = $result->fetch_assoc();
$stmt->close();
if (!$structure) die("Structure introuvable !");

// Liste équipements
$stmt = $conn->prepare("
    SELECT e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement, e.date_entree, e.marque_equipement, e.utilisateur_equipement, numero_serie_equipement,
           st.nom_structure
    FROM equipement e
    LEFT JOIN structure st ON e.id_structure = st.id_structure
    WHERE e.id_structure = ?
");
$stmt->bind_param("i", $id_structure);
$stmt->execute();
$equipements_result = $stmt->get_result();

$equipements = [];
while ($row = $equipements_result->fetch_assoc()) {
    $row['type_equipement'] = trim($row['type_equipement']);
    $row['etat_equipement'] = trim(strtolower($row['etat_equipement']));
    $equipements[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard Admin Structure</title>
<link rel="stylesheet" href="css/all.min.css"/>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
body{background:#f4f6f9;}
.sidebar{width:250px;background:#2f3e46;color:#fff;position:fixed;height:100vh;display:flex;flex-direction:column;}
.sidebar h2{text-align:center;margin:20px 0;font-size:22px;}
.sidebar a{padding:15px 20px;color:#fff;text-decoration:none;display:flex;align-items:center;gap:10px;transition:0.3s;}
.sidebar a:hover{background: #1abc9c;}
.topbar{margin-left:250px;background:#1abc9c;padding:15px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.main{margin-left:250px;padding:20px;}
.cards{display:flex;gap:20px;flex-wrap:wrap;margin-bottom:20px;}
.card{background:#fff;flex:1;min-width:200px;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);text-align:center;}
.card h3{font-size:16px;margin-bottom:10px;color:#333;}
.card p{font-size:24px;font-weight:600;color:#2f3e46;}
.search-box{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;}
.search-box input,.search-box button{padding:10px;border-radius:8px;border:1px solid #ccc;}
.search-box button{cursor:pointer;border:none;}
.search-box .btn-filter{background:#2f3e46;color:#fff;}
.search-box .btn-print{background:#f39c12;color:#fff;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 5px rgba(0,0,0,0.1);margin-bottom:20px;}
th,td{padding:12px;text-align:left;border-bottom:1px solid #eee;}
th{background:#354f52;color:#fff;}
tr:hover{background:#f1f1f1;}
.charts{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-top:30px;}
.chart-container{background:#fff;padding:20px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
@media(max-width:900px){.charts{grid-template-columns:1fr;}}
.details{display:none;background:#fafafa;}
.details td{border-top:1px solid #ddd;}
.btn-toggle{cursor:pointer;background:#2f3e46;color:#fff;border:none;padding:5px 10px;border-radius:5px;}
@media print{
    body *{visibility:hidden;}
    #printArea,#printArea *{visibility:visible;}
    #printArea{position:absolute;top:0;left:0;width:100%;}
    .search-box,.charts,.sidebar,.topbar,.cards{display:none;}
     
}
/* Style normal des liens */
a {
  text-decoration: none;
  color: #333;
  padding: 10px 15px;
  display: inline-block;
}

/* Style du lien actif */
a.active {
  background-color: #0dab79ff; /* Bleu par exemple */
  color: #fff;               /* Texte en blanc */
  border-radius: 5px;
}

/* Optionnel : effet hover */
a:hover {
  background-color: #0056b3;
  color: #fff;
}

</style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Structure</h2>
    <a href="admin_structure.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a>
<a href="gerer_equipements.php"><i class="fa fa-cogs"></i> Gérer Équipements</a>
<a href="gerer_utilisateurs.php"><i class="fa fa-users"></i> Gérer Utilisateurs</a>
<a href="profil.php"><i class="fa fa-user"></i> Profil</a>
<a href="logout.php"><i class="fa fa-sign-out-alt"></i> Déconnexion</a>
</div>

<div class="topbar">
    <div>Bienvenue, <strong><?php echo htmlspecialchars($structure['nom_structure']); ?></strong></div>
    <div><i class="fa fa-bell"></i> Notifications</div>
</div>

<div class="main">
    <div class="cards">
        <div class="card"><h3>Total</h3><p id="cardTotal">0</p></div>
        <div class="card"><h3>Actifs</h3><p id="cardActifs">0</p></div>
        <div class="card"><h3>Inactifs</h3><p id="cardInactifs">0</p></div>
        <div class="card"><h3>En Panne</h3><p id="cardPannes">0</p></div>
    </div>

    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Rechercher..." style="flex:1;">
        <input type="date" id="dateDebut">
        <input type="date" id="dateFin">
        <button class="btn-filter" onclick="applyFilters()">Filtrer</button>
        <button class="btn-print" onclick="window.print()"><i class="fa fa-print"></i> Imprimer</button>
    </div>

    <div id="printArea">
        <h2 style="text-align:center; margin-bottom:10px;">
            SGPIM - Équipements 
            <span id="periode"></span> 
            de <strong><?php echo htmlspecialchars($structure['nom_structure']); ?></strong>
        </h2>

        <table id="equipTable">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Total</th>
                    <th>Actifs</th>
                    <th>Inactifs</th>
                    <th>En Panne</th>
                    <th>Détails</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <div class="charts">
        <div class="chart-container">
            <h3>Camembert par Type & État</h3>
            <canvas id="pieChart"></canvas>
        </div>
        <div class="chart-container">
            <h3>Histogramme par Type & État</h3>
            <canvas id="barChart"></canvas>
        </div>
    </div>
</div>

<script>
const allEquipements = <?php echo json_encode($equipements); ?>;
let filteredEquipements = [...allEquipements];

const colors = {"actif":"#27ae60","inactif":"#f39c12","en panne":"#c0392b"};
const ctxPie = document.getElementById('pieChart').getContext('2d');
const ctxBar = document.getElementById('barChart').getContext('2d');

let pieChart = new Chart(ctxPie, {
    type:'pie',
    data:{labels:[], datasets:[{data:[], backgroundColor:[]}]},
    options:{responsive:true, plugins:{legend:{position:'bottom'}}}
});

let barChart = new Chart(ctxBar, {
    type:'bar',
    data:{labels:[], datasets:[]},
    options:{responsive:true, plugins:{legend:{position:'bottom'}}, scales:{y:{beginAtZero:true}}}
});

function renderTable(){
    let tbody = document.querySelector("#equipTable tbody");
    tbody.innerHTML = "";

    let groups = {};
    filteredEquipements.forEach(eq=>{
        let typeKey = eq.type_equipement.toLowerCase().trim();
        let typeDisplay = eq.type_equipement;

        if(!groups[typeKey]){
            groups[typeKey] = {
                type: typeKey,
                display: typeDisplay,
                total: 0,
                actif:0,
                inactif:0,
                panne:0,
                items: []
            };
        }

        groups[typeKey].total++;
        if(eq.etat_equipement === "actif") groups[typeKey].actif++;
        else if(eq.etat_equipement === "inactif") groups[typeKey].inactif++;
        else if(eq.etat_equipement === "en panne") groups[typeKey].panne++;
        groups[typeKey].items.push(eq);
    });

    Object.values(groups).forEach((grp,i)=>{
        let tr = document.createElement("tr");
        tr.innerHTML = `
            <td>${grp.display}</td>
            <td>${grp.total}</td>
            <td>${grp.actif}</td>
            <td>${grp.inactif}</td>
            <td>${grp.panne}</td>
            <td><button class="btn-toggle" onclick="toggleDetails(${i})">Détails</button></td>
        `;
        tbody.appendChild(tr);

        let trDetails = document.createElement("tr");
        trDetails.classList.add("details");
        trDetails.id = "details-"+i;

        let inner = `<td colspan="6"><table style="width:100%; border:1px solid #ddd;">
            <tr>
                <th>Nom équipement</th>
                <th>État</th>
                <th>Utilisateur</th>
                <th>Date entrée</th>
                <th>Marque</th>
                <th>Numéro de série</th>
            </tr>`;
        grp.items.forEach(eq=>{
            inner += `<tr>
                <td>${eq.nom_equipement}</td>
                <td>${eq.etat_equipement}</td>
                <td>${eq.utilisateur_equipement ?? "-"}</td>
                <td>${eq.date_entree}</td>
                <td>${eq.marque_equipement}</td>
                <td>${eq.numero_serie_equipement}</td>
            </tr>`;
        });
        inner += "</table></td>";
        trDetails.innerHTML = inner;
        tbody.appendChild(trDetails);
    });
}

function toggleDetails(id){
    let row = document.getElementById("details-"+id);
    row.style.display = (row.style.display=="table-row") ? "none" : "table-row";
}

function renderChartsAndCards(){
    let types = {};
    let total=0, actifs=0, inactifs=0, pannes=0;

    filteredEquipements.forEach(eq=>{
        total++;
        if(eq.etat_equipement==="actif") actifs++;
        else if(eq.etat_equipement==="inactif") inactifs++;
        else if(eq.etat_equipement==="en panne") pannes++;

        let typeKey = eq.type_equipement.toLowerCase().trim();
        if(!types[typeKey]) types[typeKey] = {display:eq.type_equipement, actif:0, inactif:0, "en panne":0};
        types[typeKey][eq.etat_equipement]++;
    });

    document.getElementById("cardTotal").innerText = total;
    document.getElementById("cardActifs").innerText = actifs;
    document.getElementById("cardInactifs").innerText = inactifs;
    document.getElementById("cardPannes").innerText = pannes;

    let labels=[], dataPie=[], colorsPie=[];
    Object.values(types).forEach(t=>{
        ["actif","inactif","en panne"].forEach(e=>{
            if(t[e]>0){
                labels.push(`${t.display} - ${e.charAt(0).toUpperCase() + e.slice(1)}`);
                dataPie.push(t[e]);
                colorsPie.push(colors[e]);
            }
        });
    });
    pieChart.data.labels = labels;
    pieChart.data.datasets[0].data = dataPie;
    pieChart.data.datasets[0].backgroundColor = colorsPie;
    pieChart.update();

    let labelsBar = Object.values(types).map(t=>t.display);
    let actifsArr=[], inactifsArr=[], pannesArr=[];
    Object.values(types).forEach(t=>{
        actifsArr.push(t.actif);
        inactifsArr.push(t.inactif);
        pannesArr.push(t["en panne"]);
    });

    barChart.data.labels = labelsBar;
    barChart.data.datasets = [
        {label:"Actifs", data:actifsArr, backgroundColor:colors.actif},
        {label:"Inactifs", data:inactifsArr, backgroundColor:colors.inactif},
        {label:"En panne", data:pannesArr, backgroundColor:colors["en panne"]}
    ];
    barChart.update();
}

function render(){renderTable(); renderChartsAndCards();}

function applyFilters(){
    let search = document.getElementById("searchInput").value.toLowerCase();
    let debut = document.getElementById("dateDebut").value;
    let fin = document.getElementById("dateFin").value;

    filteredEquipements = allEquipements.filter(eq=>{
        let ok = eq.nom_equipement.toLowerCase().includes(search) ||
                 eq.type_equipement.toLowerCase().includes(search) ||
                 eq.etat_equipement.toLowerCase().includes(search);
        let dateEq = new Date(eq.date_entree);
        if(debut && dateEq < new Date(debut)) return false;
        if(fin && dateEq > new Date(fin)) return false;
        return ok;
    });

    let periodeText="";
    if(debut && fin) periodeText=`du ${debut} au ${fin}`;
    else if(debut) periodeText=`à partir du ${debut}`;
    else if(fin) periodeText=`jusqu'au ${fin}`;
    document.getElementById("periode").innerText=periodeText;

    render();
}

document.getElementById("searchInput").addEventListener("keyup", applyFilters);
render();
</script>
</body>
</html>
