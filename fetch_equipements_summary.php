<?php
session_start();
if(!isset($_SESSION['id_user'],$_SESSION['role']) || (int)$_SESSION['role']!==1) exit;

$conn = mysqli_connect("localhost","root","","sgpi");
mysqli_set_charset($conn,"utf8");

$search = $_GET['search']??'';
$etat   = $_GET['etat']??'';
$type   = $_GET['type']??'';

$where = [];
if($search) $where[] = "(type_equipement LIKE '%$search%' OR nom_equipement LIKE '%$search%')";
if($etat) $where[] = "etat_equipement='$etat'";
if($type) $where[] = "type_equipement LIKE '%$type%'";

$sql = "SELECT type_equipement, etat_equipement AS etat, COUNT(*) AS total
        FROM Equipement".
       ($where? " WHERE ".implode(" AND ",$where):"").
       " GROUP BY type_equipement, etat_equipement
         ORDER BY type_equipement ASC";

$res = $conn->query($sql);
$data = [];
while($r = $res->fetch_assoc()) $data[] = $r;
header('Content-Type: application/json');
echo json_encode($data);
