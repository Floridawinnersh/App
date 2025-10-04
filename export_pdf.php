<?php

// Informations de connexion à la base de données
$host = "localhost";          // Serveur MySQL
$user = "root";               // Nom d'utilisateur MySQL
$password = "";               // Mot de passe MySQL
$database = "sgpi"; // Nom de ta base

// Création de la connexion
$conn = mysqli_connect($host, $user, $password, $database);

// Vérifier la connexion
if (!$conn) {
    die("Connexion échouée : " . mysqli_connect_error());
}

// Définir le jeu de caractères UTF-8 pour éviter les problèmes d’accents
mysqli_set_charset($conn, "utf8");


$search = trim($_GET['search'] ?? '');
$date_start = $_GET['date_start'] ?? '';
$date_end   = $_GET['date_end'] ?? '';
$etat       = trim($_GET['etat'] ?? '');

$where = "1"; $params=[]; $types="";

if ($search !== "") {
  $where .= " AND (
    e.nom_equipement LIKE ?
    OR e.type_equipement LIKE ?
    OR e.etat_equipement LIKE ?
    OR e.site_equipement LIKE ?
    OR e.marque_equipement LIKE ?
    OR s.nom_service LIKE ?
    OR r.nom_region LIKE ?
    OR d.nom_departement LIKE ?
    OR st.nom_structure LIKE ?
  )";
  $like = "%$search%";
  array_push($params, $like,$like,$like,$like,$like,$like,$like,$like,$like);
  $types .= "sssssssss";
}
if ($date_start && $date_end) { $where.=" AND e.date_entree BETWEEN ? AND ?"; $params[]=$date_start; $params[]=$date_end; $types.="ss"; }
elseif ($date_start) { $where.=" AND e.date_entree >= ?"; $params[]=$date_start; $types.="s"; }
elseif ($date_end) { $where.=" AND e.date_entree <= ?"; $params[]=$date_end; $types.="s"; }
if ($etat) { $where.=" AND e.etat_equipement = ?"; $params[]=$etat; $types.="s"; }

$sql = "SELECT 
          e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement,
          s.nom_service, r.nom_region, d.nom_departement, st.nom_structure,
          e.utilisateur_equipement, e.site_equipement, e.marque_equipement, e.date_entree
        FROM Equipement e
        LEFT JOIN Service s ON s.id_service=e.id_service
        LEFT JOIN Region r ON r.id_region=e.id_region
        LEFT JOIN Departement d ON d.id_departement=e.id_departement
        LEFT JOIN Structure st ON st.id_structure=e.id_structure
        WHERE $where
        ORDER BY e.date_entree DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

// Tentative DOMPDF
if (class_exists("\\Dompdf\\Dompdf")) {
  ob_start(); ?>
  <html><head>
  <style>
  body{font-family:DejaVu Sans, Arial, sans-serif;font-size:12px}
  table{width:100%;border-collapse:collapse}
  th,td{border:1px solid #ccc;padding:6px}
  th{background:#f2f2f2}
  h2{text-align:center;margin:0 0 10px}
  </style>
  </head><body>
  <h2>Export Équipements</h2>
  <table>
  <tr>
    <th>ID</th><th>Nom</th><th>Type</th><th>État</th><th>Service</th><th>Région</th>
    <th>Département</th><th>Structure</th><th>Utilisateur</th><th>Site</th><th>Marque</th><th>Date</th>
  </tr>
  <?php while($row=$res->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['id_equipement']) ?></td>
    <td><?= htmlspecialchars($row['nom_equipement']) ?></td>
    <td><?= htmlspecialchars($row['type_equipement']) ?></td>
    <td><?= htmlspecialchars($row['etat_equipement']) ?></td>
    <td><?= htmlspecialchars($row['nom_service']) ?></td>
    <td><?= htmlspecialchars($row['nom_region']) ?></td>
    <td><?= htmlspecialchars($row['nom_departement']) ?></td>
    <td><?= htmlspecialchars($row['nom_structure']) ?></td>
    <td><?= htmlspecialchars($row['utilisateur_equipement']) ?></td>
    <td><?= htmlspecialchars($row['site_equipement']) ?></td>
    <td><?= htmlspecialchars($row['marque_equipement']) ?></td>
    <td><?= htmlspecialchars($row['date_entree']) ?></td>
  </tr>
  <?php endwhile; ?>
  </table></body></html>
  <?php
  $html = ob_get_clean();
  $dompdf = new Dompdf\Dompdf();
  $dompdf->loadHtml($html, 'UTF-8');
  $dompdf->setPaper('A4', 'landscape');
  $dompdf->render();
  $dompdf->stream("equipements.pdf");
  exit;
}

// Fallback : HTML imprimable
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8">
<title>Export PDF (imprimable)</title>
<style>
body{font-family:Arial, sans-serif;font-size:12px}
h2{text-align:center}
table{width:100%;border-collapse:collapse}
th,td{border:1px solid #ccc;padding:6px}
th{background:#f2f2f2}
@media print {
  .no-print{display:none}
}
</style>
</head>
<body>
<div class="no-print" style="text-align:right;margin:10px 0">
  <button onclick="window.print()">Imprimer / Enregistrer en PDF</button>
</div>
<h2>Export Équipements</h2>
<table>
  <tr>
    <th>ID</th><th>Nom</th><th>Type</th><th>État</th><th>Service</th><th>Région</th>
    <th>Département</th><th>Structure</th><th>Utilisateur</th><th>Site</th><th>Marque</th><th>Date</th>
  </tr>
  <?php $res->data_seek(0); while($row=$res->fetch_assoc()): ?>
  <tr>
    <td><?= htmlspecialchars($row['id_equipement']) ?></td>
    <td><?= htmlspecialchars($row['nom_equipement']) ?></td>
    <td><?= htmlspecialchars($row['type_equipement']) ?></td>
    <td><?= htmlspecialchars($row['etat_equipement']) ?></td>
    <td><?= htmlspecialchars($row['nom_service']) ?></td>
    <td><?= htmlspecialchars($row['nom_region']) ?></td>
    <td><?= htmlspecialchars($row['nom_departement']) ?></td>
    <td><?= htmlspecialchars($row['nom_structure']) ?></td>
    <td><?= htmlspecialchars($row['utilisateur_equipement']) ?></td>
    <td><?= htmlspecialchars($row['site_equipement']) ?></td>
    <td><?= htmlspecialchars($row['marque_equipement']) ?></td>
    <td><?= htmlspecialchars($row['date_entree']) ?></td>
  </tr>
  <?php endwhile; ?>
</table>
</body></html>
