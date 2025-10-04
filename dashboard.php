<?php
// Vérification de session admin
session_start();

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error)
    die("Erreur : " . $conn->connect_error);

// Récupérer stats par type et état
$result = $conn->query("SELECT type_equipement, etat_equipement FROM equipement");

$stats = [];
while ($row = $result->fetch_assoc()) {
    $type = strtolower(trim($row['type_equipement'])); // tout en minuscule + supprime espaces
    $type = ucfirst($type); // première lettre en majuscule pour l'affichage

    $etat = strtolower(trim(str_replace('_', ' ', $row['etat_equipement'])));

    if (!isset($stats[$type])) {
        $stats[$type] = ['actif' => 0, 'en panne' => 0, 'inactif' => 0, 'total' => 0];
    }
    if (isset($stats[$type][$etat])) {
        $stats[$type][$etat]++;
        $stats[$type]['total']++;
    }
}

// Préparer données pour histogramme
$type_labels = array_keys($stats);
$actif_counts = [];
$enpanne_counts = [];
$inactif_counts = [];
foreach ($stats as $info) {
    $actif_counts[] = $info['actif'];
    $enpanne_counts[] = $info['en panne'];
    $inactif_counts[] = $info['inactif'];
}

// Préparer données pour camembert
$pie_labels = [];
$pie_values = [];
$pie_colors = [];
$colors = ['#4CAF50', '#FFC107',  '#F44336', '#2196F3', '#9C27B0', '#00BCD4'];
$colorIndex = 0;

foreach ($stats as $type => $info) {
    foreach ($info as $etat => $count) {
        if ($etat === 'total')
            continue;
        if ($count > 0) {
            $pie_labels[] = ucfirst($type) . " (" . ucfirst($etat) . ")";
            $pie_values[] = $count;
            $pie_colors[] = $colors[$colorIndex % count($colors)];
            $colorIndex++;
        }
    }
}
?>







<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Équipements</title>
    <link rel="stylesheet" href="css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
    <style>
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
            padding: 10px 8px;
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

        .container {
            margin-left: 230px;
            padding: 20px;
            margin-top: 20px;
            transition: margin-left 0.3s;
        }

        .cards {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 30px;
            padding: 10px;
            /* ajoute un peu d’espace intérieur */
            border-radius: 10px;
            /* arrondit les coins du conteneur */
            background-color: #f9f9f9;
            /* couleur douce en fond */
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            /* ombre plus subtile et professionnelle */
        }

        h1 {
            text-align: center;
            font-weight: bold;

        }

        .card {
            background: white;
            padding: 12px 16px;
            /* légèrement réduit pour plus de compacité */
            border-radius: 8px;
            /* coins un peu moins arrondis */
            flex: 1;
            text-align: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            /* ombre plus douce */
            margin: 0;
            /* assure qu’il n’y a pas de marge verticale inutile */
            min-width: 180px;
            /* évite que les cards soient trop étroites */
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 15px;
        }

        .filters input,
        .filters select,
        .filters button {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        th {
            background: #565756ff;
            color: white;
        }

        td.actif {
            color: green;
            font-weight: bold;
        }

        td.en_panne {
            color: red;
            font-weight: bold;
        }

        td.inactif {
            color: orange;
            font-weight: bold;
        }

        .actions button {
            background: #3498db;
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 5px;
            cursor: pointer;
        }

        .actions button:hover {
            background: #2980b9;
        }

        #detailsModal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            justify-content: center;
            align-items: center;
        }

        #detailsModal .modal-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            max-width: 900px;
            width: 95%;
            max-height: 90%;
            overflow: auto;
        }

        #detailsModal table th {
            background: #34495e;
            color: white;
        }

        .chart-box {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            width: 500px;
            text-align: center;
            margin-bottom: 30px;
        }

        canvas {
            max-width: 100%;
            height: auto;
        }

        @media(max-width:768px) {
            .sidebar {
                left: -230px;
            }

            .sidebar.collapsed {
                left: 0;
            }

            .container {
                margin-left: 0;
            }

            .topbar {
                left: 0;
            }

            .topbar .menu-toggle {
                display: block;
            }
        }

        .chart-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-around;
            gap: 20px;
            margin-top: 20px;
        }

        .chart-box {
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            width: 400px;
            /* réduire la largeur */
            text-align: center;
        }

        .chart-box h3 {
            font-size: 0.9em;
            /* plus petit titre */
            margin-bottom: 10px;
        }

        canvas {
            max-width: 100%;
            height: 200px;
            /* hauteur réduite */
        }

        .filters button {
            background: #3498db;
            /* bleu SGPIM */
            color: white;
            /* texte blanc */
            border: none;
            /* pas de bordure */
            padding: 8px 14px;
            /* un peu plus de padding */
            border-radius: 8px;
            /* coins arrondis */
            cursor: pointer;
            /* main sur hover */
            font-size: 0.9em;
            /* un peu plus petit que le texte normal */
            transition: 0.3s;
            /* transition douce au hover */
        }

        .filters button:hover {
            background: #2980b9;
            /* bleu un peu plus foncé au survol */
        }

        button {
            background: #3498db;
            /* bleu SGPIM */
            color: white;
            /* texte blanc */
            border: none;
            /* pas de bordure */
            padding: 8px 14px;
            /* un peu plus de padding */
            border-radius: 8px;
            /* coins arrondis */
            cursor: pointer;
            /* main sur hover */
            font-size: 0.9em;
            /* un peu plus petit que le texte normal */
            transition: 0.3s;
            margin: 5px;


        }

        button:hover {
            background-color: #3498db;
            color: #fff;
            cursor: pointer;
        }

        h3 {
            text-align: center;
        }

        .avatar-container {
            position: relative;
            display: inline-block;
            margin-left: 800px;
        }

        .avatar-container img {
            width: 40px;
            /* ajuste selon ta taille */
            height: 40px;
            border-radius: 50%;
        }

        .status-indicator {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 10px;
            height: 10px;
            background-color: #4CAF50;
            /* vert */
            border: 2px solid white;
            border-radius: 50%;
        }




        /* Couleurs personnalisées */
        .card.total {
            background-color: #7c7b7bff;
            /* bleu */
        }

        .card.actifs {
            background-color: #28A745;
            /* vert */
        }

        .card.panne {
            background-color: #ff3d07ff;
            /* jaune */
            color: #333;
        }

        .card.inactifs {
            background-color: #FFC107;
            /* rouge */
        }

        .logo-title {
            display: flex;
            align-items: center;
            gap: 10px;
            /* espace entre le logo et le texte */
            font-size: 24px;
        }

        .logo-icon {
            width: 50px;
            /* ajuste selon la taille souhaitée */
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

        .menu a:hover {}

        .menu li.active a {
            background-color: #1abc9c;
            color: white;
        }

        li {
            display: flex;
            align-items: center;
            gap: 8px;
            /* espace entre l’icône et le texte */
            white-space: nowrap;
            /* empêche le retour à la ligne */
        }

        .btn {
            padding: 8px 10px;
            background-color: #6ec9f0ff;
            color: white;
            border: none;
            text-decoration: none;
            font-size: 13px;
            border-radius: 5px;
            margin-left: 100px;
            

        }
    </style>
</head>

<body>

    <div class="sidebar" id="sidebar">
        <h2 class="logo-title">
            <img src="img/S.png" alt="" class="logo-icon">
            **SGPIM**
        </h2>
        <ul>
            <ul class="menu">
                <li class="active">
                    <a href="dashboard.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Dashboard</span>
                    </a>
                </li>

              

                <li>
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

    <div class="container">
        <h1>Dashboard des équipements</h1>

        <!-- Cards -->
        <div class="cards">
            <div class="card total">
                <h3>Total Équipements</h3>
                <p><?= array_sum(array_column($stats, 'total')) ?></p>
            </div>
            <div class="card actifs">
                <h3>Actifs</h3>
                <p><?= array_sum(array_column($stats, 'actif')) ?></p>
            </div>
            <div class="card panne">
                <h3>En panne</h3>
                <p><?= array_sum(array_column($stats, 'en panne')) ?></p>
            </div>
            <div class="card inactifs">
                <h3>Inactifs</h3>
                <p><?= array_sum(array_column($stats, 'inactif')) ?></p>
            </div>
        </div>

        <!-- Filtres + Export -->
        <div class="filters">
            <input type="text" id="search" placeholder="Recherche libre (type, marque...)">
            <select id="etatFilter">
                <option value="">Tous états</option>
                <option value="actif">Actif</option>
                <option value="en panne">En panne</option>
                <option value="inactif">Inactif</option>
            </select>
            <input type="text" id="region" placeholder="Régions (ex: Nord,Sud)">
            <input type="text" id="service" placeholder="Services (ex: It...)">
            <input type="text" id="structure" placeholder="Structures (ex: DSI,DRH)">
            <input type="date" id="start_date">
            <input type="date" id="end_date">
            <button onclick="applyFilters()">Filtrer</button>
            <button onclick="exportTableToCSV('equipements.csv')">Exporter CSV</button>
            <button onclick="exportTableToPDF()">Exporter PDF</button>
        </div>
        <!-- Tableau -->
        <table id="equipTable">
            <tr>
                <th>Type_equipement</th>
                <th>Total</th>
                <th>Actif</th>
                <th>En panne</th>
                <th>Inactif</th>
                <th>Actions</th>
            </tr>

            <?php foreach ($stats as $type => $info): ?>
                <tr data-region="<?= htmlspecialchars($info['region'] ?? '') ?>"
                    data-departement="<?= htmlspecialchars($info['departement'] ?? '') ?>"
                    data-service="<?= htmlspecialchars($info['service'] ?? '') ?>"
                    data-structure="<?= htmlspecialchars($info['structure'] ?? '') ?>">
                    <td><?= htmlspecialchars($type) ?></td>
                    <td><?= $info['total'] ?></td>
                    <td class="actif"><?= $info['actif'] ?></td>
                    <td class="en_panne"><?= $info['en panne'] ?></td>
                    <td class="inactif"><?= $info['inactif'] ?></td>
                    <td>
                        <button onclick="showEquipementDetails('<?= htmlspecialchars($type) ?>')">📋 Détails</button>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>


        <script>
            // Filtre côté serveur via AJAX
            function applyFilters() {
                const search = document.getElementById('search').value;
                const etat = document.getElementById('etatFilter').value;
                const region = document.getElementById('region').value;
                const service = document.getElementById('service').value;
                const structure = document.getElementById('structure').value;
                const start_date = document.getElementById('start_date').value;
                const end_date = document.getElementById('end_date').value;

                const params = new URLSearchParams({
                    search, etat, region, service, structure, start_date, end_date
                });

                fetch('filter_equipements.php?' + params.toString())
                    .then(res => res.json())
                    .then(data => {
                        // code pour remplir le tableau

                        let tbody = '';
                        data.forEach(row => {
                            tbody += `<tr>
                    <td>${row.type_equipement}</td>
                    <td>${row.total}</td>
                    <td class="actif">${row.actif}</td>
                    <td class="en_panne">${row.en_panne}</td>
                    <td class="inactif">${row.inactif}</td>
                    <td>${row.region || '--'}</td>
                    <td>${row.service || '--'}</td>
                    <td>${row.structure || '--'}</td>
                </tr>`;
                        });

                        document.querySelector('#equipTable').innerHTML = `
                <tr>
                    <th>Type</th>
                    <th>Total</th>
                    <th>Actif</th>
                    <th>En panne</th>
                    <th>Inactif</th>
                    <th>Région</th>
                    <th>Service</th>
                    <th>Structure</th>
                </tr>` + tbody;
                    })
                    .catch(err => console.error("Erreur lors du filtrage :", err));
            }




            // Export CSV
            function exportTableToCSV(filename) {
                let csv = [];
                document.querySelectorAll("#equipTable tr").forEach(tr => {
                    let row = [];
                    tr.querySelectorAll("td,th").forEach(td => row.push('"' + td.innerText + '"'));
                    csv.push(row.join(","));
                });
                let blob = new Blob([csv.join("\n")], { type: 'text/csv' });
                let link = document.createElement('a');
                link.href = URL.createObjectURL(blob);
                link.download = filename;
                link.click();
            }

            // Export PDF
            function exportTableToPDF() {
                const { jsPDF } = window.jspdf;
                let doc = new jsPDF();
                doc.autoTable({ html: '#equipTable' });
                doc.save('equipements.pdf');
            }
        </script>



        <!-- Modal unique pour tous les détails -->
        <div id="detailsModal"
            style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
            <div style="background:#fff; padding:20px; width:90%; max-height:90%; overflow:auto; border-radius:8px;">
                <h3 id="modalTitle">Détails</h3>
                <div id="detailsContent"></div>
                <br>
                <button onclick="closeModal() ">Fermer</button>
                <button onclick="exportDetailsToPDF()"
                    style="margin-bottom:15px; background:#2c3e50; color:#fff; padding:8px 15px; border:none; border-radius:5px; cursor:pointer;">
                    📄 Exporter en PDF
                </button>

            </div>
        </div>

        <script>
            function showEquipementDetails(type) {
                fetch('equipement_details_ajax.php?type_equipement=' + encodeURIComponent(type))
                    .then(res => res.json())
                    .then(data => {
                        document.getElementById('modalTitle').innerText = `Détails de l’équipement : ${type}`;

                        if (data.length === 0) {
                            document.getElementById('detailsContent').innerHTML = `<p style="color:red;">Aucun équipement trouvé pour le type "${type}".</p>`;
                            document.getElementById('detailsModal').style.display = 'flex';
                            return;
                        }

                        let totalGlobal = 0, totalActif = 0, totalEnPanne = 0, totalInactif = 0;
                        let html = `<table border="1" width="100%" style="border-collapse:collapse; font-size:14px;">
                            <caption style="caption-side:top; font-weight:bold; margin-bottom:10px;">Nombre total : ${data.length}</caption>
                            <thead style="background:#2c3e50; color:white;">
                                <tr>
                                    <th>Région</th>
                                    <th>Département</th>
                                    <th>Service</th>
                                    <th>Structure</th>
                                    <th>Total</th>
                                    <th>Actif</th>
                                    <th>En panne</th>
                                    <th>Inactif</th>
                                </tr>
                            </thead>
                            <tbody>`;

                        data.forEach((e, index) => {
                            const region = e.region || '--';
                            const dep = e.departement || '--';
                            const service = e.service || '--';
                            const structure = e.structure && e.structure.trim() !== '' ? e.structure : '--';

                            html += `<tr style="background:${index % 2 === 0 ? '#fff' : '#f7f7f7'};">
                            <td>${region}</td>
                            <td>${dep}</td>
                            <td>${service}</td>
                            <td>${structure}</td>
                            <td>${e.total}</td>
                            <td>${e.actif}</td>
                            <td>${e.en_panne}</td>
                            <td>${e.inactif}</td>
                         </tr>`;

                            totalGlobal += parseInt(e.total);
                            totalActif += parseInt(e.actif);
                            totalEnPanne += parseInt(e.en_panne);
                            totalInactif += parseInt(e.inactif);
                        });

                        html += `<tr style="background:#dfe6e9; font-weight:bold;">
                        <td colspan="4" style="text-align:right;">TOTAL</td>
                        <td>${totalGlobal}</td>
                        <td>${totalActif}</td>
                        <td>${totalEnPanne}</td>
                        <td>${totalInactif}</td>
                     </tr>`;
                        html += '</tbody></table>';

                        document.getElementById('detailsContent').innerHTML = html;
                        document.getElementById('detailsModal').style.display = 'flex';
                    })
                    .catch(err => {
                        console.error("Erreur lors du chargement des détails :", err);
                        document.getElementById('detailsContent').innerHTML = `<p style="color:red;">Une erreur est survenue.</p>`;
                        document.getElementById('detailsModal').style.display = 'flex';
                    });
            }

        </script>
        <script>
            function exportDetailsToPDF() {
                const { jsPDF } = window.jspdf;
                let doc = new jsPDF('p', 'mm', 'a4');
                let content = document.getElementById('detailsContent');

                let y = 10;
                doc.setFontSize(16);
                doc.text(" **SGPIM* Détails des Equipeemts", 105, y, { align: "center" });
                y += 10;

                let tables = content.querySelectorAll('table');
                tables.forEach((table, index) => {
                    if (index > 0) y += 10; // espace entre les tables
                    doc.autoTable({
                        html: table,
                        startY: y,
                        theme: 'grid',
                        styles: { fontSize: 8, cellPadding: 2 },
                        headStyles: { fillColor: [44, 62, 80] }
                    });
                    y = doc.lastAutoTable.finalY;
                    if (y > 250) {
                        doc.addPage();
                        y = 10;
                    }
                });

                doc.save('details_equipement.pdf');
            }

        </script>

        <!-- Bouton -->
        <a href="detail_region.php" class="btn">
            <i class="fa-solid fa-map"></i> Gérer les régions
        </a>

        <a href="detail_departement.php" class="btn">
            <i class="fa-solid fa-building"></i> Gérer les départements
        </a>

        <a href="detail_structure.php" class="btn">
            <i class="fa-solid fa-users"></i> Gérer les structures
        </a>














        <!-- Graphiques -->
        <div class="chart-container">
            <div class="chart-box">
                <h3>Histogramme par Type et État</h3>
                <canvas id="barChart"></canvas>
            </div>
            <div class="chart-box">
                <h3>Répartition par Type et État</h3>
                <canvas id="pieChart"></canvas>
            </div>
        </div>

    </div>






    <script>
        // Sidebar
        function toggleSidebar() { document.getElementById('sidebar').classList.toggle('collapsed'); }
        document.querySelectorAll('.sidebar ul li').forEach(item => {
            item.addEventListener('click', () => {
                document.querySelector('.sidebar ul li.active')?.classList.remove('active');
                item.classList.add('active');
            });
        });

        // Modal

        function closeModal() { document.getElementById('detailsModal').style.display = 'none'; }



        // Export CSV
        function exportTableToCSV(filename) {
            let csv = [];
            let rows = document.querySelectorAll("#equipTable tr");
            rows.forEach(row => {
                let cols = row.querySelectorAll("td, th");
                let rowData = [];
                cols.forEach(col => rowData.push('"' + col.innerText.replace(/"/g, '""') + '"'));
                csv.push(rowData.join(","));
            });
            let csvFile = new Blob([csv.join("\n")], { type: "text/csv" });
            let downloadLink = document.createElement("a");
            downloadLink.download = filename;
            downloadLink.href = window.URL.createObjectURL(csvFile);
            downloadLink.style.display = "none";
            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }

        // Export PDF
        function exportTableToPDF() {
            const { jsPDF } = window.jspdf;
            let doc = new jsPDF();
            let headers = [];
            let body = [];

            document.querySelectorAll("#equipTable tr").forEach((tr, index) => {
                let row = [];
                tr.querySelectorAll("td, th").forEach(td => row.push(td.innerText));
                if (index === 0) headers = row;
                else body.push(row);
            });

            doc.autoTable({ head: [headers], body: body });
            doc.save("equipements.pdf");
        }

        // Graphiques
        new Chart(document.getElementById('barChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($type_labels) ?>,
                datasets: [
                    { label: 'Actif', data: <?= json_encode($actif_counts) ?>, backgroundColor: '#4CAF50' },
                    { label: 'En panne', data: <?= json_encode($enpanne_counts) ?>, backgroundColor: '#F44336' },
                    { label: 'Inactif', data: <?= json_encode($inactif_counts) ?>, backgroundColor: '#FFC107' }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'top' }, tooltip: { enabled: true } },
                scales: { y: { beginAtZero: true } }
            }
        });

        new Chart(document.getElementById('pieChart'), {
            type: 'pie',
            data: {
                labels: <?= json_encode($pie_labels) ?>,
                datasets: [{
                    data: <?= json_encode($pie_values) ?>,
                    backgroundColor: <?= json_encode($pie_colors) ?>,
                    hoverOffset: 10
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' }, tooltip: { enabled: true } }
            }
        });
    </script>
    <script>


    </script>




    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>


</body>



</html>