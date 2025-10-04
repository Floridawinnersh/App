<?php
$conn=new mysqli("localhost","root","", "sgpi");

// Entrées (AJAX)
$search = trim($_GET['search'] ?? '');
$date_start = $_GET['date_start'] ?? '';
$date_end   = $_GET['date_end'] ?? '';
$etat       = trim($_GET['etat'] ?? ''); // Actif / Inactif / En panne

// Construction WHERE + params
$where = "1";
$params = [];
$types  = "";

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

if ($date_start !== "" && $date_end !== "") {
  $where .= " AND e.date_entree BETWEEN ? AND ?";
  array_push($params, $date_start, $date_end);
  $types .= "ss";
} elseif ($date_start !== "") {
  $where .= " AND e.date_entree >= ?";
  $params[] = $date_start; $types .= "s";
} elseif ($date_end !== "") {
  $where .= " AND e.date_entree <= ?";
  $params[] = $date_end; $types .= "s";
}

if ($etat !== "") {
  $where .= " AND e.etat_equipement = ?";
  $params[] = $etat; $types .= "s";
}

// Requête principale (avec jointures pour noms)
$sql = "SELECT 
          e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement,
          e.utilisateur_equipement, e.site_equipement, e.marque_equipement,
          e.date_entree, e.id_service, e.id_region, e.id_departement, e.id_structure,
          s.nom_service, r.nom_region, d.nom_departement, st.nom_structure
        FROM Equipement e
        LEFT JOIN Service s     ON s.id_service = e.id_service
        LEFT JOIN Region r      ON r.id_region = e.id_region
        LEFT JOIN Departement d ON d.id_departement = e.id_departement
        LEFT JOIN Structure st  ON st.id_structure = e.id_structure
        WHERE $where
        ORDER BY e.date_entree DESC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

$rows = [];
while ($row = $res->fetch_assoc()) {
  $rows[] = $row;
}

// Stats pour charts (recalculées sur le même filtre)
$stats = []; // par type/état
foreach ($rows as $r) {
  $type = $r['type_equipement'] ?: 'N/A';
  $etat = strtolower(trim($r['etat_equipement'] ?? ''));
  if (!isset($stats[$type])) {
    $stats[$type] = ['actif'=>0,'en panne'=>0,'inactif'=>0];
  }
  if (isset($stats[$type][$etat])) {
    $stats[$type][$etat]++;
  }
}
$type_labels = array_keys($stats);
$actif_counts = []; $panne_counts = []; $inactif_counts = [];
$total_actif = $total_inactif = $total_panne = 0;

foreach ($stats as $info) {
  $actif_counts[]   = $info['actif'];
  $panne_counts[]   = $info['en panne'];
  $inactif_counts[] = $info['inactif'];
  $total_actif   += $info['actif'];
  $total_inactif += $info['inactif'];
  $total_panne   += $info['en panne'];
}
$total = $total_actif + $total_inactif + $total_panne;
$pourcentage_actif = $total > 0 ? round(($total_actif/$total)*100) : 0;

// Données camembert détaillé (type + état) -> labels comme "Ordinateur (Actif)"
$pie_labels = [];
$pie_values = [];
$pie_colors = [];
$palette = ['#4c7a62','#9aa6b2','#c7a951','#b86262','#7a87b8','#6aa0a3','#b88ca8','#8aa36e'];
$ci = 0;

foreach ($stats as $type => $info) {
  foreach ($info as $etatK => $count) {
    if ($count > 0) {
      $pie_labels[] = ucfirst($type) . " (" . ucfirst($etatK) . ")";
      $pie_values[] = $count;
      $pie_colors[] = $palette[$ci % count($palette)];
      $ci++;
    }
  }
}

echo json_encode([
  "rows" => $rows,
  "charts" => [
    "bar" => [
      "labels" => $type_labels,
      "actif"  => $actif_counts,
      "panne"  => $panne_counts,
      "inactif"=> $inactif_counts
    ],
    "pie" => [
      "labels" => $pie_labels,
      "values" => $pie_values,
      "colors" => $pie_colors
    ],
    "gauge" => [
      "actif_percent" => $pourcentage_actif
    ]
  ]
], JSON_UNESCAPED_UNICODE);

