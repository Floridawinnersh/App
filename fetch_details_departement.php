<?php
session_start();
if(!isset($_SESSION['id_user']) || $_SESSION['role']!=='Admin' || empty($_SESSION['id_service']) || empty($_SESSION['id_departement'])){
    http_response_code(403);
    exit("Accès refusé");
}

if(!isset($_POST['type'])) exit("Type manquant");

$type = $_POST['type'];
$id_departement = $_SESSION['id_departement'];
$id_service = $_SESSION['id_service'];

$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur connexion : ".$conn->connect_error);
mysqli_set_charset($conn,"utf8");

$stmt = $conn->prepare("
    SELECT  e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement, e.utilisateur_equipement,date_entree, 
           s.nom_service AS service, d.nom_departement AS departement
    FROM equipement e
    JOIN service s ON e.id_service = s.id_service
    JOIN departement d ON e.id_departement = d.id_departement
    WHERE e.id_departement = ? AND e.id_service = ? AND e.type_equipement = ?
");
$stmt->bind_param("iis",$id_departement,$id_service,$type);
$stmt->execute();
$res = $stmt->get_result();
$details = [];
while($row = $res->fetch_assoc()){
    $details[] = $row;
}
$stmt->close();
$conn->close();

echo json_encode($details);
