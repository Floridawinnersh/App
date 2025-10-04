<?php
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die(json_encode(["success"=>false]));
$id = (int)$_GET['id'];
$res = $conn->query("SELECT * FROM equipement WHERE id_equipement=$id");
if($res && $res->num_rows){
    echo json_encode(["success"=>true, "equipement"=>$res->fetch_assoc()]);
} else {
    echo json_encode(["success"=>false]);
}
