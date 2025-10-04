<?php
session_start();
if (!isset($_SESSION['id_structure'])) {
    header("Location: inde.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

$id_structure = intval($_SESSION['id_structure']);

// SUPPRESSION
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM equipement WHERE id_equipement=? AND id_structure=?");
    $stmt->bind_param("ii", $id, $id_structure);
    if($stmt->execute()){
        header("Location: gerer_equipements.php?deleted=1");
        exit;
    }
    $stmt->close();
}

// LISTE ÉQUIPEMENTS
$res = $conn->prepare("
    SELECT e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement, e.date_entree, 
           e.marque_equipement, e.utilisateur_equipement, e.numero_serie_equipement,
           s.nom_structure
    FROM equipement e
    LEFT JOIN structure s ON e.id_structure=s.id_structure
    WHERE e.id_structure=?
    ORDER BY e.date_entree DESC
");
$res->bind_param("i", $id_structure);
$res->execute();
$result = $res->get_result();
$equipements = $result->fetch_all(MYSQLI_ASSOC);
$res->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gérer Équipements</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
<style>
body{margin:0;font-family:'Segoe UI',sans-serif;background:#f4f6f9;}
.sidebar{width:250px;background: #2f3e46;color: #fff;position:fixed;height:100vh;display:flex;flex-direction:column;}
.sidebar h2{text-align:center;margin:20px 0;}
.sidebar a{padding:15px 20px;color: #fff;text-decoration:none;display:flex;align-items:center;gap:10px;}
.sidebar a:hover{background: #15b784ff;}
.topbar{margin-left:250px;background:#1abc9c;padding:15px 20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.main{margin-left:250px;padding:20px;}
button.add-btn{padding:10px 20px;border:none;border-radius:5px;background:#2f3e46;color:#fff;cursor:pointer;margin-bottom:10px;}
table{width:100%;border-collapse:collapse;background:#fff;box-shadow:0 2px 5px rgba(0,0,0,0.1);border-radius:8px;overflow:hidden;margin-top:20px;}
th,td{padding:12px;text-align:left;border-bottom:1px solid #eee;}
th{background:#354f52;color:#fff;}
tr:hover{background:#f1f1f1;}
.details{display:none;background:#fafafa;}
.details td{border-top:1px solid #ddd;}
.btn-toggle{cursor:pointer;background:#2f3e46;color:#fff;border:none;padding:5px 10px;border-radius:5px;}
.search-box{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:10px;}
.search-box input,.search-box button{padding:8px;border-radius:5px;border:1px solid #ccc;}
.search-box .btn-filter{background:#2f3e46;color:#fff;border:none;}
.search-box .btn-reset{background:#c0392b;color:#fff;border:none;}
.action-btn{padding:2px 6px;border-radius:3px;color:#fff;text-decoration:none;margin-right:5px;}
.modify{background:#2980b9;}
.delete{background:#c0392b;}
.alert {
    padding: 12px 14px;
    margin-bottom: 20px;
    border-radius: 6px;
    font-weight: 500;
    text-align:center;
    background:#d4edda;
    color:#155724;
    border:1px solid #c3e6cb;
    opacity:1;
    transition: opacity 0.5s ease, max-height 0.5s ease, margin 0.5s ease;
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
  background-color: #1ec28eff; /* Bleu par exemple */
  color: #fff;               /* Texte en blanc */
  border-radius: 5px;
}

/* Optionnel : effet hover */
a:hover {
  background-color: #00b383ff;
  color: #fff;
}


</style>
</head>
<body>

<div class="sidebar">
    <h2>Admin Structure</h2>
    <a href="admin_structure.php"><i class="fa fa-home"></i> Dashboard</a>
    <a href="gerer_equipements.php " class="active"><i class="fa fa-cogs"></i> Gérer Équipements</a>
    <a href="gerer_utilisateurs.php"><i class="fa fa-users"></i> Gérer Utilisateurs</a>
    <a href="profil.php"><i class="fa fa-user"></i> Profil</a>
    <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Déconnexion</a>
</div>

<div class="topbar">
    <h3>Gestion des Équipements</h3>
</div>

<div class="main">

    <?php if(isset($_GET['deleted'])): ?>
        <div class="alert">✅ Équipement supprimé avec succès.</div>
    <?php endif; ?>
    <?php if(isset($_GET['success']) || isset($_GET['updated'])): ?>
        <div class="alert">✅ Équipement mis à jour avec succès.</div>
    <?php endif; ?>

    <button class="add-btn" onclick="window.location.href='ajouter_equipement.php'">
        <i class="fa fa-plus"></i> Ajouter un équipement
    </button>

    <div class="search-box">
        <input type="text" id="searchInput" placeholder="Recherche par type, état ou nom...">
        <input type="date" id="dateDebut">
        <input type="date" id="dateFin">
        <button class="btn-filter" onclick="applyFilters()">Filtrer</button>
        <button class="btn-reset" onclick="resetFilters()">Réinitialiser</button>
    </div>

    <table>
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
        <tbody id="equipTable"></tbody>
    </table>
</div>

<script>
let allEquipements = <?php echo json_encode($equipements); ?>;

function groupEquipements(equipements){
    let grouped = {};
    equipements.forEach(eq => {
        let typeKey = eq.type_equipement.trim().toLowerCase();
        const etat = eq.etat_equipement.toLowerCase();
        if(!grouped[typeKey]) grouped[typeKey] = {
            type: eq.type_equipement.trim(),
            total: 0,
            actif: 0,
            inactif: 0,
            panne: 0,
            items: []
        };
        grouped[typeKey].total++;
        if(etat === "actif") grouped[typeKey].actif++;
        else if(etat === "inactif") grouped[typeKey].inactif++;
        else if(etat === "en panne") grouped[typeKey].panne++;
        grouped[typeKey].items.push(eq);
    });
    return grouped;
}

function renderTable(equipements){
    const tbody = document.getElementById("equipTable");
    tbody.innerHTML = "";
    const grouped = groupEquipements(equipements);
    Object.values(grouped).forEach((grp,i) => {
        let tr = document.createElement("tr");
        tr.innerHTML = `
            <td>${grp.type}</td>
            <td>${grp.total}</td>
            <td>${grp.actif}</td>
            <td>${grp.inactif}</td>
            <td>${grp.panne}</td>
            <td><button class="btn-toggle" onclick="toggleDetails(${i})">Détails</button></td>
        `;
        tbody.appendChild(tr);

        let trDetails = document.createElement("tr");
        trDetails.classList.add("details");
        trDetails.id = "details-" + i;

        let inner = `<td colspan="6"><table style="width:100%; border:1px solid #ddd;">
            <tr>
                <th>Nom équipement</th>
                <th>État</th>
                <th>Utilisateur</th>
                <th>Date entrée</th>
                <th>Marque</th>
                <th>Numéro de série</th>
                <th>Actions</th>
            </tr>`;
        grp.items.forEach(eq => {
            inner += `<tr>
                <td>${eq.nom_equipement}</td>
                <td>${eq.etat_equipement}</td>
                <td>${eq.utilisateur_equipement ?? "-"}</td>
                <td>${eq.date_entree}</td>
                <td>${eq.marque_equipement}</td>
                <td>${eq.numero_serie_equipement}</td>
                <td>
                    <a href="modifier_equipement.php?id=${eq.id_equipement}" class="action-btn modify">✏️</a>
                    <a href="?delete=${eq.id_equipement}" class="action-btn delete" onclick="return confirm('Voulez-vous vraiment supprimer cet équipement ?');">🗑️</a>
                </td>
            </tr>`;
        });
        inner += "</table></td>";
        trDetails.innerHTML = inner;
        tbody.appendChild(trDetails);
    });
}

function toggleDetails(id){
    const row = document.getElementById("details-" + id);
    row.style.display = (row.style.display === "table-row") ? "none" : "table-row";
}

function applyFilters(){
    const search = document.getElementById("searchInput").value.toLowerCase();
    const debut = document.getElementById("dateDebut").value;
    const fin = document.getElementById("dateFin").value;

    const filtered = allEquipements.filter(eq => {
        let matchSearch = eq.type_equipement.toLowerCase().includes(search) 
                        || eq.etat_equipement.toLowerCase().includes(search)
                        || eq.nom_equipement.toLowerCase().includes(search);
        let matchDate = true;
        const dateEq = new Date(eq.date_entree);
        if(debut) matchDate = matchDate && (dateEq >= new Date(debut));
        if(fin) matchDate = matchDate && (dateEq <= new Date(fin));
        return matchSearch && matchDate;
    });
    renderTable(filtered);
}

function resetFilters(){
    document.getElementById("searchInput").value = '';
    document.getElementById("dateDebut").value = '';
    document.getElementById("dateFin").value = '';
    renderTable(allEquipements);
}

// Initial render
renderTable(allEquipements);

// Fade out alert
document.addEventListener('DOMContentLoaded', function(){
    const alert = document.querySelector('.alert');
    if(alert){
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.maxHeight = '0';
            alert.style.margin = '0';
            setTimeout(() => alert.remove(), 600);
        }, 5000); // 5 secondes
    }
});
</script>

</body>
</html>
