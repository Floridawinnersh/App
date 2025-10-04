<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['id_region'])) { echo json_encode([]); exit; }

$conn = new mysqli("localhost","root","","sgpi");
if ($conn->connect_error) { http_response_code(500); echo json_encode(['error'=>'db']); exit; }
$conn->set_charset("utf8");

$id_region = (int)$_SESSION['id_region'];
$id_dept = isset($_POST['id_departement']) ? (int)$_POST['id_departement'] : 0;
$etat = $_POST['etat'] ?? '';
$type = $_POST['type'] ?? '';
$service = $_POST['service'] ?? '';

if ($id_dept <= 0) { echo json_encode(['equipements'=>[], 'utilisateurs'=>[]]); exit; }

// equipements
$conds = "e.id_departement = ? AND e.id_region = ?";
$params = [$id_dept, $id_region];
$types = "ii";

if ($etat !== '') { $conds .= " AND e.etat_equipement = ?"; $params[] = $etat; $types .= "s"; }
if ($type !== '') { $conds .= " AND e.type_equipement = ?"; $params[] = $type; $types .= "s"; }
if ($service !== '') { $conds .= " AND e.id_service = ?"; $params[] = (int)$service; $types .= "i"; }

$sql = "SELECT e.nom_equipement, e.type_equipement, e.etat_equipement, s.nom_service, st.nom_structure
        FROM equipement e
        LEFT JOIN service s ON e.id_service = s.id_service
        LEFT JOIN structure st ON e.id_structure = st.id_structure
        WHERE $conds
        ORDER BY e.nom_equipement ASC";
$stmt = $conn->prepare($sql);
$bind = array_merge([$types], $params);
$refs = [];
foreach ($bind as $k => $v) $refs[$k] = &$bind[$k];
call_user_func_array([$stmt, 'bind_param'], $refs);
$stmt->execute();
$res = $stmt->get_result();
$equipements = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// utilisateurs
$sqlU = "SELECT u.nom_complet, u.username, r.nom_role, u.email
         FROM utilisateur u
         LEFT JOIN role r ON u.id_role = r.id_role
         WHERE u.id_departement = ? ORDER BY u.nom_complet ASC";
$stmt2 = $conn->prepare($sqlU);
$stmt2->bind_param("i", $id_dept);
$stmt2->execute();
$res2 = $stmt2->get_result();
$utilisateurs = $res2->fetch_all(MYSQLI_ASSOC);
$stmt2->close();

echo json_encode(['equipements'=>$equipements, 'utilisateurs'=>$utilisateurs], JSON_UNESCAPED_UNICODE);
$conn->close();
