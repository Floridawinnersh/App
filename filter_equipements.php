<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// Récupérer les filtres depuis l'URL
$search = $_GET['search'] ?? '';
$etat = $_GET['etat'] ?? '';
$region = $_GET['region'] ?? '';
$service = $_GET['service'] ?? '';
$departement = $_GET['departement'] ?? '';
$structure = $_GET['structure'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Construire la requête SQL avec JOIN
$sql = "
SELECT 
    e.type_equipement,
    SUM(CASE WHEN e.etat_equipement = 'actif' THEN 1 ELSE 0 END) AS actif,
    SUM(CASE WHEN e.etat_equipement = 'en panne' THEN 1 ELSE 0 END) AS en_panne,
    SUM(CASE WHEN e.etat_equipement = 'inactif' THEN 1 ELSE 0 END) AS inactif,
    COUNT(*) AS total,
    r.nom_region AS region,
    d.nom_departement AS departement,
    s.nom_service AS service,
    st.nom_structure AS structure
FROM equipement e
LEFT JOIN Region r ON e.id_region = r.id_region
LEFT JOIN Departement d ON e.id_departement = d.id_departement
LEFT JOIN Service s ON e.id_service = s.id_service
LEFT JOIN Structure st ON e.id_structure = st.id_structure
WHERE 1=1
";

// Ajout des filtres
$params = [];
$types = '';

if ($search !== '') {
    $sql .= " AND e.type_equipement LIKE ?";
    $params[] = "%$search%";
    $types .= 's';
}
if ($etat !== '') {
    $sql .= " AND e.etat_equipement = ?";
    $params[] = $etat;
    $types .= 's';
}
if ($region !== '') {
    $sql .= " AND r.nom_region LIKE ?";
    $params[] = "%$region%";
    $types .= 's';
}
if ($departement !== '') {
    $sql .= " AND d.nom_departement LIKE ?";
    $params[] = "%$departement%";
    $types .= 's';
}
if ($service !== '') {
    $sql .= " AND s.nom_service LIKE ?";
    $params[] = "%$service%";
    $types .= 's';
}
if ($structure !== '') {
    $sql .= " AND st.nom_structure LIKE ?";
    $params[] = "%$structure%";
    $types .= 's';
}
if ($start_date !== '' && $end_date !== '') {
    $sql .= " AND e.date_creation BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    $types .= 'ss';
}

$sql .= " GROUP BY e.type_equipement, r.nom_region, d.nom_departement, s.nom_service, st.nom_structure";

// Préparer et exécuter
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$data = [];
while ($row = $result->fetch_assoc()) {
    $data[] = $row;
}

echo json_encode($data);
?>
