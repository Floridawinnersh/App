<?php
session_start();
if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'Admin' || empty($_SESSION['id_service']) || empty($_SESSION['id_departement']) || !empty($_SESSION['id_region'])) {
    die("Accès refusé ! Seuls les admins départementaux peuvent accéder.");
}

$username = $_SESSION['username'];
$id_departement = $_SESSION['id_departement'];
$id_service = $_SESSION['id_service'];
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Admin Départemental - Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            padding-top: 60px;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: 230px;
            height: 100%;
            background: #2c3e50;
            color: white;
            padding-top: 20px;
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
            font-weight: bold;;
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
            border-radius: 10px;
            margin-left: 8px;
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
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-top: 13px;
        }

        .main {
            margin-left: 230px;
            padding: 20px;
        }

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
            box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
            text-align: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }

        .card-total {
            background: linear-gradient(135deg, #2f80ed, #56ccf2);
        }

        .card-actifs {
            background: linear-gradient(135deg, #16a34a, #4ade80);
        }

        .card-inactifs {
            background: linear-gradient(135deg, #6b7280, #9ca3af);
        }

        .card-panne {
            background: linear-gradient(135deg, #d63447, #ff7b7b);
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            overflow-x: auto;
        }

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

        @media(max-width:768px) {
            .cards {
                flex-direction: column;
            }

            .topbar {
                left: 0;
            }

            .main {
                margin-left: 0;
                padding-top: 80px;
            }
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
            margin-right: 84px;
        }
        .sidebar {
    position: fixed; top:0; left:0; width:230px; height:100%; background:#2c3e50; color:#ecf0f1;
    display:flex; flex-direction:column; padding:20px; z-index:1000;
}

.sidebar h2 img { width:50px; border-radius:50%; margin-bottom:15px; }

    </style>
</head>

<body>

    <!-- SIDEBAR -->
    <div class="sidebar">
        <h2><img src="img/S.png" alt="Logo">**SGPIM**</h2>
        <ul class="menu">
            <li><a href="admin_departemental.php" class="active"><i class="fas fa-chart-line"></i> Dashboard</a></li>
            <li><a href="gerer_equipement.php"><i class="fas fa-desktop"></i> Gérer Équipements</a></li>
            <li><a href="gerer_utilisateur.php"><i class="fas fa-users"></i> Gérer Utilisateurs</a></li>
            <li><a href="accueil.php"><i class="fas fa-user-circle"></i> Profil</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a></li>
        </ul>
    </div>

    <!-- TOPBAR -->
    <div class="topbar">
        <span>Dashboard Départemental - Bonjour <?= htmlspecialchars($username) ?></span>
        <div class="profile">
            <img src="img/contacts_8483659.png" alt="Avatar">
            <span class="status-indicator"></span>
            Admin1
        </div>
    </div>

    <!-- MAIN -->
    <div class="main">
        <!-- CARDS -->
        <div class="cards">
            <div class="card card-total">
                <h4>Total Équipements</h4>
                <p id="total">0</p>
            </div>
            <div class="card card-actifs">
                <h4>Actifs</h4>
                <p id="actifs">0</p>
            </div>
            <div class="card card-inactifs">
                <h4>Inactifs</h4>
                <p id="inactifs">0</p>
            </div>
            <div class="card card-panne">
                <h4>En Panne</h4>
                <p id="en_panne">0</p>
            </div>
        </div>

        <!-- TABLEAU -->
        <div class="table-container">
            <h4>Équipements par Type</h4>
            <div class="mb-2">
                <input type="text" id="searchTable" class="form-control w-25" placeholder="Recherche...">
                <button id="printTable" class="btn btn-sm btn-primary mt-1">Imprimer</button>
            </div>
            <table class="table table-bordered table-striped" id="equipTable">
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
                <tbody id="equipementsTable"></tbody>
            </table>
        </div>

        <!-- GRAPHIQUES -->
        <div class="chart-container">
          <div class="chart-box">
    <h5>Répartition par Type et État (Camembert)</h5>
    <canvas id="pieChart"></canvas>
</div>

            <div class="chart-box">
                <h5>Histogramme par type et état</h5><canvas id="barChart"></canvas>
            </div>
        </div>
    </div>

    <!-- MODAL DETAILS -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails équipements</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-bordered table-striped" id="detailsTable"></table>
                </div>
            </div>
        </div>
    </div>

    <script>
        let pieChart, barChart;

        // Charger les données
        function loadDashboard() {
            $.ajax({
                url: "fetch_data_departement.php",
                type: "POST",
                dataType: "json",
                success: function (data) {
                    $("#total").text(data.total);
                    $("#actifs").text(data.actifs);
                    $("#inactifs").text(data.inactifs);
                    $("#en_panne").text(data.en_panne);

                    // Remplir tableau
                    let rows = "";
                    data.grouped.forEach(function (row) {
                        rows += `<tr>
                    <td>${row.type_equipement}</td>
                    <td>${row.total}</td>
                    <td>${row.actifs}</td>
                    <td>${row.inactifs}</td>
                    <td>${row.en_panne}</td>
                    <td><button class="btn btn-info btn-sm details-btn" data-type="${row.type_equipement}">Détails</button></td>
                </tr>`;
                    });
                    $("#equipementsTable").html(rows);

                   // Camembert unique (par type + état combinés)
const pieLabels = [];
const pieValues = [];
const pieColors = [];

data.grouped.forEach(r => {
    if (r.actifs > 0) {
        pieLabels.push(r.type_equipement + " (Actif)");
        pieValues.push(r.actifs);
        pieColors.push("#16a34a");
    }
    if (r.inactifs > 0) {
        pieLabels.push(r.type_equipement + " (Inactif)");
        pieValues.push(r.inactifs);
        pieColors.push("#6b7280");
    }
    if (r.en_panne > 0) {
        pieLabels.push(r.type_equipement + " (En Panne)");
        pieValues.push(r.en_panne);
        pieColors.push("#d63447");
    }
});

if (pieChart) pieChart.destroy();
pieChart = new Chart(document.getElementById("pieChart"), {
    type: 'pie',
    data: {
        labels: pieLabels,
        datasets: [{
            data: pieValues,
            backgroundColor: pieColors
        }]
    },
    options: { responsive: true }
});


                    // Histogramme par type et état
                    const labels = data.grouped.map(r => r.type_equipement);
                    const actifs = data.grouped.map(r => r.actifs);
                    const inactifs = data.grouped.map(r => r.inactifs);
                    const enPanne = data.grouped.map(r => r.en_panne);
                    if (barChart) barChart.destroy();
                    barChart = new Chart(document.getElementById("barChart"), {
                        type: "bar",
                        data: {
                            labels: labels, datasets: [
                                { label: "Actifs", data: actifs, backgroundColor: "#16a34a" },
                                { label: "Inactifs", data: inactifs, backgroundColor: "#6b7280" },
                                { label: "En Panne", data: enPanne, backgroundColor: "#d63447" }
                            ]
                        },
                        options: { responsive: true, scales: { y: { beginAtZero: true } } }
                    });
                }
            });
        }

        // Détails modal
        $(document).on('click', '.details-btn', function () {
            const type = $(this).data('type');
            $.ajax({
                url: "fetch_details_departement.php",
                type: "POST",
                data: { type: type },
                dataType: "json",
                success: function (data) {
                    let rows = "<tr><th>Nom</th><th>Type</th><th>État</th><th>Service</th><th>Département</th><th>Utilisateur</th><th>Date entrée</tr>";
                    data.forEach(eq => {
                        rows += `<tr><td>${eq.nom_equipement}</td><td>${eq.type_equipement}</td><td>${eq.etat_equipement}</td><td>${eq.service}</td><td>${eq.departement}</td><td>${eq.utilisateur_equipement}</td><td>${eq.date_entree}</td></tr>`;
                    });
                    $("#detailsTable").html(rows);
                    const myModal = new bootstrap.Modal(document.getElementById('detailsModal'));
                    myModal.show();
                }
            });
        });

        // Recherche
        $("#searchTable").on("keyup", function () {
            const val = $(this).val().toLowerCase();
            $("#equipTable tbody tr").filter(function () {
                $(this).toggle($(this).text().toLowerCase().indexOf(val) > -1)
            });
        });

        // Imprimer
        $("#printTable").click(function () {
            const printContents = document.getElementById("equipTable").outerHTML;
            const win = window.open('', '', 'height=600,width=800');
            win.document.write('<html><head><title>Impression</title></head><body>' + printContents + '</body></html>');
            win.document.close();
            win.print();
        });

        $(document).ready(loadDashboard);
    </script>
</body>

</html>