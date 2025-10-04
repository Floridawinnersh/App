<?php
session_start();
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$id_region = $_SESSION['id_region'];
$type = $_POST['type_equipement'] ?? '';
$etat = $_POST['etat'] ?? '';
$service = $_POST['service'] ?? '';

$where = "e.type_equipement=? AND e.id_region=? AND e.id_service IS NOT NULL AND e.id_structure IS NULL AND e.id_departement IS NULL";
$params = [$type, $id_region];
$types = "si";

if($etat) { $where .= " AND e.etat_equipement=?"; $params[] = $etat; $types.="s";}
if($service) { $where .= " AND e.id_service=(SELECT id_service FROM Service WHERE nom_service=?)"; $params[]=$service; $types.="s";}

$stmt = $conn->prepare("SELECT e.nom_equipement, e.type_equipement, e.etat_equipement,
s.nom_structure AS structure, sv.nom_service AS service, r.nom_region AS region, d.nom_departement AS departement
FROM equipement e
LEFT JOIN Structure s ON e.id_structure=s.id_structure
LEFT JOIN Service sv ON e.id_service=sv.id_service
LEFT JOIN Region r ON e.id_region=r.id_region
LEFT JOIN Departement d ON e.id_departement=d.id_departement
WHERE $where");

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$details=[];
while($row=$result->fetch_assoc()) $details[]=$row;

echo json_encode($details);
?>
