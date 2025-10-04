<?php
session_start();
// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$id_region = $_SESSION['id_region'];

// Types
$res1 = $conn->query("SELECT DISTINCT type_equipement FROM equipement WHERE id_region=$id_region AND id_service IS NOT NULL AND id_structure IS NULL AND id_departement IS NULL");
$types = [];
while($row = $res1->fetch_assoc()) $types[] = $row['type_equipement'];

// Services
$res2 = $conn->query("SELECT DISTINCT s.nom_service FROM equipement e 
LEFT JOIN Service s ON e.id_service=s.id_service
WHERE e.id_region=$id_region AND e.id_service IS NOT NULL AND e.id_structure IS NULL AND e.id_departement IS NULL");
$services = [];
while($row = $res2->fetch_assoc()) $services[] = $row['nom_service'];

echo json_encode(['types'=>$types, 'services'=>$services]);
?>
