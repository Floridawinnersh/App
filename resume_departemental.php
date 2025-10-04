<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header("Location: inde.php");
    exit;
}

$mysqli = new mysqli("localhost","root","","sgpi");
if ($mysqli->connect_error) die("Erreur de connexion : " . $mysqli->connect_error);
$mysqli->set_charset("utf8");

function buildWhere(&$params,&$types,$etat,$type,$departement,$date_from,$date_to){
    $where = " WHERE e.id_departement IS NOT NULL ";
    if($etat!=='') { $where.=" AND e.etat_equipement=? "; $params[]=$etat; $types.="s"; }
    if($type!=='') { $where.=" AND e.type_equipement=? "; $params[]=$type; $types.="s"; }
    if($departement!=='') { $where.=" AND e.id_departement=? "; $params[]=intval($departement); $types.="i"; }
    if($date_from!=='') { $where.=" AND DATE(e.date_entree)>=? "; $params[]=$date_from; $types.="s"; }
    if($date_to!=='')   { $where.=" AND DATE(e.date_entree)<=? "; $params[]=$date_to; $types.="s"; }
    return $where;
}

if(isset($_GET['action']) || isset($_POST['action'])) {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_GET['action'] ?? $_POST['action'] ?? '';

    if($action=='filters'){
        $deps = []; $res = $mysqli->query("SELECT id_departement, nom_departement FROM departement ORDER BY nom_departement");
        while($row=$res->fetch_assoc()) $deps[]=$row;

        $types=[]; $res2 = $mysqli->query("SELECT DISTINCT type_equipement FROM equipement WHERE id_departement IS NOT NULL ORDER BY type_equipement");
        while($row=$res2->fetch_assoc()) $types[]=$row['type_equipement'];

        echo json_encode([
            'departements'=>$deps,
            'types'=>$types,
            'etats'=>['actif','inactif','en panne']
        ]);
        exit;
    }

    if($action=='fetch'){
        $etat = $_REQUEST['etat'] ?? '';
        $type = $_REQUEST['type'] ?? '';
        $departement = $_REQUEST['departement'] ?? '';
        $date_from = $_REQUEST['date_from'] ?? '';
        $date_to = $_REQUEST['date_to'] ?? '';

        $params=[]; $types="";
        $where = buildWhere($params,$types,$etat,$type,$departement,$date_from,$date_to);

        // Totaux
        $sqlTotals = "
            SELECT 
                COUNT(*) AS total,
                SUM(CASE WHEN e.etat_equipement='actif' THEN 1 ELSE 0 END) AS actifs,
                SUM(CASE WHEN e.etat_equipement='inactif' THEN 1 ELSE 0 END) AS inactifs,
                SUM(CASE WHEN e.etat_equipement='en panne' THEN 1 ELSE 0 END) AS en_panne
            FROM equipement e
            $where
        ";
        $stmt = $mysqli->prepare($sqlTotals);
        if($types) $stmt->bind_param($types,...$params);
        $stmt->execute();
        $tot = $stmt->get_result()->fetch_assoc();

        // Tableau groupé
        $sqlGrouped = "
            SELECT 
                d.nom_departement,
                e.type_equipement,
                COUNT(*) AS total,
                SUM(CASE WHEN e.etat_equipement='actif' THEN 1 ELSE 0 END) AS actifs,
                SUM(CASE WHEN e.etat_equipement='inactif' THEN 1 ELSE 0 END) AS inactifs,
                SUM(CASE WHEN e.etat_equipement='en panne' THEN 1 ELSE 0 END) AS en_panne
            FROM equipement e
            LEFT JOIN departement d ON e.id_departement=d.id_departement
            $where
            GROUP BY d.id_departement, e.type_equipement
            ORDER BY d.nom_departement, e.type_equipement
        ";
        $stmt2 = $mysqli->prepare($sqlGrouped);
        if($types) $stmt2->bind_param($types,...$params);
        $stmt2->execute();
        $grouped=[]; $resG=$stmt2->get_result();
        while($row=$resG->fetch_assoc()) $grouped[]=$row;

        echo json_encode([
            'total'=>intval($tot['total']??0),
            'actifs'=>intval($tot['actifs']??0),
            'inactifs'=>intval($tot['inactifs']??0),
            'en_panne'=>intval($tot['en_panne']??0),
            'grouped'=>$grouped
        ]);
        exit;
    }

    if($action=='details'){
        $dept_name = $_REQUEST['dept_name'] ?? '';
        $type_name = $_REQUEST['type_name'] ?? '';

        $params=[]; $types="";
        $where=" WHERE e.id_departement IS NOT NULL ";
        if($dept_name!==''){ $where.=" AND d.nom_departement=? "; $params[]=$dept_name; $types.="s"; }
        if($type_name!==''){ $where.=" AND e.type_equipement=? "; $params[]=$type_name; $types.="s"; }

        $sqlDetails = "
            SELECT 
                e.id_equipement,
                e.nom_equipement,
                e.type_equipement,
                e.etat_equipement,
                s.nom_service AS service,
                d.nom_departement AS departement,
                st.nom_structure AS structure
            FROM equipement e
            LEFT JOIN service s ON e.id_service=s.id_service
            LEFT JOIN departement d ON e.id_departement=d.id_departement
            LEFT JOIN structure st ON e.id_structure=st.id_structure
            $where
            ORDER BY d.nom_departement, e.type_equipement, e.nom_equipement
        ";
        $stmt3=$mysqli->prepare($sqlDetails);
        if($types) $stmt3->bind_param($types,...$params);
        $stmt3->execute();
        $rows=[]; $resD=$stmt3->get_result();
        while($r=$resD->fetch_assoc()) $rows[]=$r;
        echo json_encode($rows);
        exit;
    }

    if($action=='update'){
        $id = intval($_POST['id'] ?? 0);
        $nom = $_POST['nom'] ?? '';
        $etat = $_POST['etat'] ?? '';

        if($id>0){
            $stmt=$mysqli->prepare("UPDATE equipement SET nom_equipement=?, etat_equipement=? WHERE id_equipement=?");
            $stmt->bind_param("ssi",$nom,$etat,$id);
            if($stmt->execute()) echo json_encode(['success'=>true]);
            else echo json_encode(['error'=>'Impossible de mettre à jour']);
        } else echo json_encode(['error'=>'ID invalide']);
        exit;
    }

    if($action=='delete'){
        $id = intval($_POST['id'] ?? 0);
        if($id>0){
            $stmt=$mysqli->prepare("DELETE FROM equipement WHERE id_equipement=?");
            $stmt->bind_param("i",$id);
            if($stmt->execute()) echo json_encode(['success'=>true]);
            else echo json_encode(['error'=>'Impossible de supprimer']);
        } else echo json_encode(['error'=>'ID invalide']);
        exit;
    }

    echo json_encode(['error'=>'Action inconnue']);
    exit;
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Résumé Départemental</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="css/all.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<style>
/* --------- Base --------- */
:root{--sidebar-w:230px;--brand:#1abc9c;--dark:#2c3e50;--bg:#eef2f6;--card:#ffffff;--muted:#6b7785;}
*{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family: Inter, Arial, sans-serif;background: linear-gradient(180deg, #f7fafc 0%, #eef2f6 100%);color:#1f2937;}
.sidebar{position:fixed; inset:0 auto 0 0;width:var(--sidebar-w); background:var(--dark); color: #ecf0f1; z-index:1000; display:flex; flex-direction:column; padding:16px 10px; box-shadow: 4px 0 16px rgba(0,0,0,.08);}
.sidebar .brand{display:flex; align-items:center; gap:10px; padding:10px 12px; margin-bottom:8px; border-radius:12px; background:rgba(255,255,255,.06);}
.sidebar .brand img{width:40px; height:40px; border-radius:20px; object-fit:cover}
.sidebar .brand span{font-weight:700; letter-spacing:.3px}
.sidebar .menu{list-style:none; margin:12px 0 0 0; padding:0}
.sidebar .menu li a{display:flex; align-items:center; gap:10px; padding:10px 12px; margin:6px 4px; color: #ecf0f1; text-decoration:none; border-radius:10px; transition:all .2s ease;}
.sidebar .menu li a:hover, .sidebar .menu li a.active{background:var(--brand); color: #fff; transform: translateY(-1px); box-shadow: inset 4px 0 0 #ffffffff;}
.topbar{position:fixed; left:var(--sidebar-w); right:0; top:0; height:64px; background:var(--brand); color: #fff; display:flex; align-items:center; justify-content:space-between; padding:0 18px; z-index:900; box-shadow:0 6px 18px rgba(0,0,0,.08);}
.topbar .title{font-weight:700}.topbar .who{display:flex; align-items:center; gap:10px; font-weight:600}
.main{margin-left:var(--sidebar-w); padding:96px 28px 28px;} 
.card-shell{background:rgba(255,255,255,.7); backdrop-filter: blur(10px); border:1px solid rgba(15,23,42,.06); border-radius:18px; box-shadow: 0 10px 30px rgba(2,8,20,.06); padding:22px;}
.kpis{display:grid; grid-template-columns: repeat(4, minmax(180px,1fr)); gap:16px; margin-bottom:18px;}
.kpi{border-radius:16px; padding:16px 18px; color: #fff; display:flex; align-items:flex-start; justify-content:space-between; box-shadow: 0 8px 22px rgba(0,0,0,.08);}
.kpi .label{opacity:.95; font-weight:600}.kpi .value{font-size:26px; font-weight:800; margin-top:6px}
.kpi.total{background:#3498db}.kpi.actifs{background: #1abc9c}.kpi.inactifs{background: #95a5a6}.kpi.panne{background: #e74c3c;}
.filters{display:flex; gap:10px; flex-wrap:wrap; align-items:end; margin-bottom:14px;}
.filters .form-select, .filters .form-control{min-width:180px}
.filters .btn{height:42px}
.table-wrap{background:var(--card); border-radius:14px; padding:16px; box-shadow:0 10px 30px rgba(2,8,20,.06);}
.table thead th{background: #f1f5f9; color: #111827; border-bottom:1px solid #e5e7eb}
.actions .btn{padding:4px 10px}
.charts{display:grid; grid-template-columns: repeat(2, minmax(280px,1fr)); gap:16px; margin-top:16px}
.chart-box{background:var(--card); border-radius:14px; padding:16px; box-shadow:0 10px 30px rgba(2,8,20,.06)}
@media(max-width: 992px){.kpis{grid-template-columns:repeat(2,1fr)} .charts{grid-template-columns:1fr} .topbar{left:0} .main{margin-left:0}}
img{
  width: 40px;
  height: 40px;
  border-radius: 50%;
}
h2{
  font-size: 25px;
  font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
  font-weight: bold;
  text-align: center;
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

<aside class="sidebar">
  <div class="sidebar">
    <h2 class="logo-title">
    <img src="img/S.png" alt="" class="logo-icon">
    **SGPIM**
   </h2>
  <ul class="menu">
    <li><a href="admin_regional.php"><i class="fas fa-chart-line"></i> Dashboard</a></li>
    <li><a class="active" href="#"><i class="fas fa-layer-group"></i> Résumé Départemental</a></li>
    <li><a href="equipement_region.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
    <li><a href="User_region.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
    <li><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
    <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
  </ul>
</aside>


<div class="topbar">
  <strong>Resumé Départemental</strong>
  <div class="profile">
        <div class="avatar-container">
            <img src="img/contacts_8483659.png" alt="Avatar">
            <span class="status-indicator"></span>
        </div>
         Admin
    </div>
</div>


<main class="main">
  <div class="card-shell">
    <section class="kpis">
      <div class="kpi total"><div><div class="label">Total Équipements</div><div class="value" id="kpi-total">0</div></div><i class="fas fa-boxes fa-2x"></i></div>
      <div class="kpi actifs"><div><div class="label">Actifs</div><div class="value" id="kpi-actifs">0</div></div><i class="fas fa-check-circle fa-2x"></i></div>
      <div class="kpi inactifs"><div><div class="label">Inactifs</div><div class="value" id="kpi-inactifs">0</div></div><i class="fas fa-pause-circle fa-2x"></i></div>
      <div class="kpi panne"><div><div class="label">En panne</div><div class="value" id="kpi-panne">0</div></div><i class="fas fa-exclamation-triangle fa-2x"></i></div>
    </section>

    <section class="filters">
      <div><label class="form-label">Département</label><select id="filterDepartement" class="form-select"><option value="">Tous</option></select></div>
      <div><label class="form-label">Type</label><select id="filterType" class="form-select"><option value="">Tous</option></select></div>
      <div><label class="form-label">État</label><select id="filterEtat" class="form-select"><option value="">Tous</option><option value="actif">Actif</option><option value="inactif">Inactif</option><option value="en panne">En panne</option></select></div>
      <div><label class="form-label">Du</label><input type="date" id="filterFrom" class="form-control"></div>
      <div><label class="form-label">Au</label><input type="date" id="filterTo" class="form-control"></div>
      <div><button id="applyFilters" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrer</button></div>
    </section>

    <section class="table-wrap">
      <div class="d-flex align-items-center justify-content-between mb-2"><h5 class="m-0">Équipements par Département & Type</h5></div>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead>
            <tr><th>Département</th><th>Type Équipement</th><th class="text-center">Total</th><th class="text-center">Actifs</th><th class="text-center">Inactifs</th><th class="text-center">En Panne</th><th>Actions</th></tr>
          </thead>
          <tbody id="resumeTable"></tbody>
        </table>
      </div>
    </section>

    <section class="charts">
      <div class="chart-box"><h6 class="mb-3">Répartition par Type & État (camembert)</h6><canvas id="pieChart" height="180"></canvas></div>
      <div class="chart-box"><h6 class="mb-3">État par Type (barres)</h6><canvas id="barChart" height="180"></canvas></div>
    </section>

  </div>
</main>

<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="detailsModalLabel">Détails</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <div class="table-responsive">
          <table class="table table-striped">
            <thead>
              <tr><th>Nom</th><th>Type</th><th>État</th><th>Structure</th><th>Service</th><th>Département</th></tr>
            </thead>
            <tbody id="detailsTable"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let pieChart, barChart;

function loadFilters(){
  $.getJSON('resume_departemental.php', {action:'filters'}, function(data){
    let depHtml = '<option value="">Tous</option>';
    data.departements.forEach(d => depHtml += `<option value="${d.id_departement}">${d.nom_departement}</option>`);
    $('#filterDepartement').html(depHtml);
    let typeHtml = '<option value="">Tous</option>';
    data.types.forEach(t => typeHtml += `<option value="${t}">${t}</option>`);
    $('#filterType').html(typeHtml);
  });
}

function updateCharts(grouped){
  const labels = [...new Set(grouped.map(r=>r.type_equipement))];
  const actifMap={}, inactifMap={}, panneMap={};
  labels.forEach(l=>{ actifMap[l]=0; inactifMap[l]=0; panneMap[l]=0; });
  grouped.forEach(r=>{ actifMap[r.type_equipement]+=parseInt(r.actifs); inactifMap[r.type_equipement]+=parseInt(r.inactifs); panneMap[r.type_equipement]+=parseInt(r.en_panne); });

  const pieData={labels:labels,datasets:[{data:labels.map(l=>actifMap[l]+inactifMap[l]+panneMap[l]),backgroundColor:['#1abc9c','#3498db','#e74c3c']}]} ;
  const barData={labels:labels,datasets:[
    {label:'Actifs',backgroundColor:'#1abc9c',data:labels.map(l=>actifMap[l])},
    {label:'Inactifs',backgroundColor:'#95a5a6',data:labels.map(l=>inactifMap[l])},
    {label:'En Panne',backgroundColor:'#e74c3c',data:labels.map(l=>panneMap[l])}
  ]};

  if(pieChart) pieChart.destroy(); pieChart=new Chart($('#pieChart'),{type:'pie',data:pieData});
  if(barChart) barChart.destroy(); barChart=new Chart($('#barChart'),{type:'bar',data:barData,options:{responsive:true,scales:{y:{beginAtZero:true}}}});
}

function fetchData(){
  const params={
    action:'fetch',
    departement:$('#filterDepartement').val(),
    type:$('#filterType').val(),
    etat:$('#filterEtat').val(),
    date_from:$('#filterFrom').val(),
    date_to:$('#filterTo').val()
  };
  $.getJSON('resume_departemental.php', params, function(data){
    $('#kpi-total').text(data.total); $('#kpi-actifs').text(data.actifs); $('#kpi-inactifs').text(data.inactifs); $('#kpi-panne').text(data.en_panne);
    let html='';
    data.grouped.forEach(r=>{
      html+=`<tr>
        <td>${r.nom_departement}</td>
        <td>${r.type_equipement}</td>
        <td class="text-center">${r.total}</td>
        <td class="text-center">${r.actifs}</td>
        <td class="text-center">${r.inactifs}</td>
        <td class="text-center">${r.en_panne}</td>
        <td class="actions text-center"><button class="btn btn-sm btn-primary btn-detail" data-dept="${r.nom_departement}" data-type="${r.type_equipement}"><i class="fas fa-eye"></i></button></td>
      </tr>`;
    });
    $('#resumeTable').html(html);
    updateCharts(data.grouped);
  });
}

$(document).ready(function(){
  loadFilters(); fetchData();
  $('#applyFilters').click(fetchData);

  $(document).on('click','.btn-detail',function(){
    const dept=$(this).data('dept'), type=$(this).data('type');
    $.getJSON('resume_departemental.php', {action:'details', dept_name:dept, type_name:type}, function(rows){
      let html='';
      rows.forEach(r=>{
        html+=`<tr>
          <td>${r.nom_equipement}</td>
          <td>${r.type_equipement}</td>
          <td>${r.etat_equipement}</td>
          <td>${r.structure || ''}</td>
          <td>${r.service || ''}</td>
          <td>${r.departement || ''}</td>
        </tr>`;
      });
      $('#detailsTable').html(html);
      new bootstrap.Modal(document.getElementById('detailsModal')).show();
    });
  });
});
</script>

</body>
</html>
