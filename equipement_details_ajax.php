<?php
header('Content-Type: application/json; charset=utf-8');
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    echo json_encode(['error' => $conn->connect_error]);
    exit;
}

$type = isset($_GET['type_equipement']) ? trim($_GET['type_equipement']) : '';
if ($type === '') {
    echo json_encode(['error' => 'Type d\'équipement non spécifié']);
    exit;
}

$sql = "
SELECT
   
    COALESCE(r.nom_region,'') AS region,
    COALESCE(d.nom_departement,'') AS departement,
    COALESCE(s.nom_service,'') AS service,
    COALESCE(st.nom_structure,'') AS structure,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='actif' THEN 1 ELSE 0 END) AS actif,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='en panne' THEN 1 ELSE 0 END) AS en_panne,
    SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='inactif' THEN 1 ELSE 0 END) AS inactif,
    COUNT(*) AS total
FROM equipement e
LEFT JOIN structure st ON e.id_structure = st.id_structure
LEFT JOIN service s ON e.id_service = s.id_service
LEFT JOIN departement d ON e.id_departement = d.id_departement
LEFT JOIN region r ON e.id_region = r.id_region
WHERE LOWER(TRIM(e.type_equipement)) = LOWER('$type')
GROUP BY r.nom_region, d.nom_departement, s.nom_service, st.nom_structure
ORDER BY r.nom_region, d.nom_departement, st.nom_structure, s.nom_service
";


$result = $conn->query($sql);
$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}
echo json_encode($data, JSON_UNESCAPED_UNICODE);
$conn->close();
?>
