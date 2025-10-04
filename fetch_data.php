<?php
session_start();
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$id_region = $_SESSION['id_region'];
$etat = $_POST['etat'] ?? '';
$type = $_POST['type'] ?? '';
$service = $_POST['service'] ?? '';

$where = "id_region=$id_region AND id_service IS NOT NULL AND id_structure IS NULL AND id_departement IS NULL";
if($etat) $where .= " AND etat_equipement='$etat'";
if($type) $where .= " AND type_equipement='$type'";
if($service) $where .= " AND id_service=(SELECT id_service FROM Service WHERE nom_service='$service')";

// Total et états
$res = $conn->query("SELECT COUNT(*) as total,
SUM(CASE WHEN etat_equipement='actif' THEN 1 ELSE 0 END) as actifs,
SUM(CASE WHEN etat_equipement='inactif' THEN 1 ELSE 0 END) as inactifs,
SUM(CASE WHEN etat_equipement='en panne' THEN 1 ELSE 0 END) as en_panne
FROM equipement WHERE $where");
$data = $res->fetch_assoc();

// Regroupé par type
$grouped = [];
$res2 = $conn->query("SELECT type_equipement,
COUNT(*) as total,
SUM(CASE WHEN etat_equipement='actif' THEN 1 ELSE 0 END) as actifs,
SUM(CASE WHEN etat_equipement='inactif' THEN 1 ELSE 0 END) as inactifs,
SUM(CASE WHEN etat_equipement='en panne' THEN 1 ELSE 0 END) as en_panne
FROM equipement WHERE $where GROUP BY type_equipement");
while($row = $res2->fetch_assoc()) $grouped[] = $row;

echo json_encode(['total'=>$data['total'],'actifs'=>$data['actifs'],'inactifs'=>$data['inactifs'],'en_panne'=>$data['en_panne'],'grouped'=>$grouped]);
?>
