<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['id_region'])) { echo json_encode([]); exit; }

$conn = new mysqli("localhost","root","","sgpi");
if ($conn->connect_error) { http_response_code(500); echo json_encode(['error'=>'db']); exit; }
$conn->set_charset("utf8");

$id_region = (int)$_SESSION['id_region'];
$etat = $_POST['etat'] ?? '';
$type = $_POST['type'] ?? '';
$service = $_POST['service'] ?? '';

// Build dynamic SQL conditions for equipment (applies to both totals and grouped)
$conditions = "e.id_region = ?";
$params = [$id_region];
$types = "i";

// we only consider equipments that belong to a department (resume departemental)
$conditions .= " AND e.id_departement IS NOT NULL";

if ($etat !== '') {
    $conditions .= " AND e.etat_equipement = ?";
    $params[] = $etat; $types .= "s";
}
if ($type !== '') {
    $conditions .= " AND e.type_equipement = ?";
    $params[] = $type; $types .= "s";
}
if ($service !== '') {
    // service is passed as id_service
    $conditions .= " AND e.id_service = ?";
    $params[] = (int)$service; $types .= "i";
}

// Totals for the region (respecting filters)
$sqlTotals = "SELECT 
    COUNT(*) AS total,
    SUM(e.etat_equipement = 'actif') AS actifs,
    SUM(e.etat_equipement = 'inactif') AS inactifs,
    SUM(e.etat_equipement = 'en panne') AS en_panne
  FROM equipement e
  WHERE $conditions";

$stmt = $conn->prepare($sqlTotals);
if (!$stmt) { http_response_code(500); echo json_encode(['error'=>'prepare']); exit; }
$stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Grouped by department: count equipments by dept and state
$sqlGrouped = "SELECT d.id_departement, d.nom_departement,
    COUNT(e.id_equipement) AS total,
    SUM(e.etat_equipement = 'actif') AS actifs,
    SUM(e.etat_equipement = 'inactif') AS inactifs,
    SUM(e.etat_equipement = 'en panne') AS en_panne
  FROM departement d
  LEFT JOIN equipement e ON e.id_departement = d.id_departement AND ($conditions)
  WHERE d.id_region = ?
  GROUP BY d.id_departement
  ORDER BY d.nom_departement ASC";

// For the grouped query we need to pass the same params twice: the ones used in the ON (...) and the d.id_region last.
// Build parameter list: first params for ($conditions) then id_region for WHERE d.id_region
$params_group = $params;
$types_group = $types;
$params_group[] = $id_region;
$types_group .= 'i';

$stmt2 = $conn->prepare($sqlGrouped);
if (!$stmt2) { http_response_code(500); echo json_encode(['error'=>'prepare2','sql'=>$sqlGrouped]); exit; }

// bind dynamically
$bind_names = [];
$bind_names[] = $types_group;
foreach ($params_group as $k => $v) { $bind_names[] = &$params_group[$k]; }
call_user_func_array(array($stmt2, 'bind_param'), $bind_names);

$stmt2->execute();
$result = $stmt2->get_result();
$grouped = [];
$deptIds = [];
while ($r = $result->fetch_assoc()) {
    $grouped[] = $r;
    $deptIds[] = $r['id_departement'];
}
$stmt2->close();

// Users count per department (single query)
$users_count = [];
if (!empty($deptIds)) {
    $placeholders = implode(',', array_fill(0, count($deptIds), '?'));
    $sqlUsers = "SELECT id_departement, COUNT(*) AS users_count FROM utilisateur WHERE id_departement IN ($placeholders) GROUP BY id_departement";
    $stmt3 = $conn->prepare($sqlUsers);
    // bind ints
    $typesU = str_repeat('i', count($deptIds));
    $bind = array_merge([$typesU], $deptIds);
    $refs = [];
    foreach ($bind as $k => $v) $refs[$k] = &$bind[$k];
    call_user_func_array([$stmt3, 'bind_param'], $refs);
    $stmt3->execute();
    $r3 = $stmt3->get_result();
    while ($row = $r3->fetch_assoc()) { $users_count[$row['id_departement']] = (int)$row['users_count']; }
    $stmt3->close();
}

// Attach users_count to grouped rows
foreach ($grouped as &$g) {
    $g['users_count'] = isset($users_count[$g['id_departement']]) ? (int)$users_count[$g['id_departement']] : 0;
    // ensure integer values
    $g['total'] = (int)$g['total'];
    $g['actifs'] = (int)$g['actifs'];
    $g['inactifs'] = (int)$g['inactifs'];
    $g['en_panne'] = (int)$g['en_panne'];
}

echo json_encode([
  'total' => (int)$res['total'],
  'actifs' => (int)$res['actifs'],
  'inactifs' => (int)$res['inactifs'],
  'en_panne' => (int)$res['en_panne'],
  'grouped' => $grouped
], JSON_UNESCAPED_UNICODE);

$conn->close();
