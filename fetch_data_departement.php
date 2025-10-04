<?php
session_start();
if(!isset($_SESSION['id_user']) || $_SESSION['role']!=='Admin' || empty($_SESSION['id_service']) || empty($_SESSION['id_departement'])){
    http_response_code(403);
    exit("Accès refusé");
}

$id_departement = $_SESSION['id_departement'];
$id_service = $_SESSION['id_service'];

$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur connexion : ".$conn->connect_error);
mysqli_set_charset($conn,"utf8");

// Total général et par état
$data = [];
$res = $conn->query("
    SELECT COUNT(*) as total,
           SUM(etat_equipement='actif') as actifs,
           SUM(etat_equipement='inactif') as inactifs,
           SUM(etat_equipement='en panne') as en_panne
    FROM equipement
    WHERE id_departement=$id_departement AND id_service=$id_service
");
$data = $res->fetch_assoc();

// Groupé par type
$grouped = [];
$res2 = $conn->query("
    SELECT type_equipement,
           COUNT(*) as total,
           SUM(etat_equipement='actif') as actifs,
           SUM(etat_equipement='inactif') as inactifs,
           SUM(etat_equipement='en panne') as en_panne
    FROM equipement
    WHERE id_departement=$id_departement AND id_service=$id_service
    GROUP BY type_equipement
");
while($row = $res2->fetch_assoc()){
    $grouped[] = $row;
}

echo json_encode([
    "total"=>$data['total'] ?? 0,
    "actifs"=>$data['actifs'] ?? 0,
    "inactifs"=>$data['inactifs'] ?? 0,
    "en_panne"=>$data['en_panne'] ?? 0,
    "grouped"=>$grouped
]);
$conn->close();
