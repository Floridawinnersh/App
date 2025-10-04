<?php
header('Content-Type: application/json; charset=utf-8');

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    echo json_encode(['error' => $conn->connect_error]);
    exit;
}

$type = isset($_GET['type']) ? $conn->real_escape_string(trim($_GET['type'])) : '';

$sql = "
SELECT 
    r.nom_region AS region,
    d.nom_departement AS departement,
    e.type_equipement AS type,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='actif' THEN 1 ELSE 0 END) AS actif,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='en panne' THEN 1 ELSE 0 END) AS en_panne,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='inactif' THEN 1 ELSE 0 END) AS inactif,
    COUNT(*) AS total
FROM equipement e
LEFT JOIN departement d ON e.id_departement = d.id_departement
LEFT JOIN region r ON e.id_region = r.id_region
";

if($type !== '') {
    $sql .= " WHERE LOWER(TRIM(e.type_equipement)) = LOWER('$type')";
}

$sql .= " GROUP BY r.nom_region, d.nom_departement, e.type_equipement
          ORDER BY r.nom_region, d.nom_departement, e.type_equipement";

$result = $conn->query($sql);
if(!$result){
    echo json_encode(['error' => $conn->error]);
    exit;
}

$data = [];
while($row = $result->fetch_assoc()){
    $region = $row['region'];
    $departement = $row['departement'];
    if(!isset($data[$region])) $data[$region] = [];
    if(!isset($data[$region][$departement])) $data[$region][$departement] = [];
    $data[$region][$departement][] = [
        'type' => $row['type'],
        'total' => (int)$row['total'],
        'actif' => (int)$row['actif'],
        'en_panne' => (int)$row['en_panne'],
        'inactif' => (int)$row['inactif']
    ];
}

echo json_encode($data, JSON_UNESCAPED_UNICODE);
$conn->close();
?>
