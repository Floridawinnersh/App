<?php
$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur : ".$conn->connect_error);

$sql = "
SELECT d.nom_departement AS departement,
       e.type_equipement AS type,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='actif' THEN 1 ELSE 0 END) AS actif,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='en panne' THEN 1 ELSE 0 END) AS en_panne,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='inactif' THEN 1 ELSE 0 END) AS inactif,
       COUNT(*) AS total
FROM equipement e
LEFT JOIN departement d ON e.id_departement=d.id_departement
WHERE e.id_departement IS NOT NULL
GROUP BY d.nom_departement, e.type_equipement
ORDER BY d.nom_departement, e.type_equipement
";

$result = $conn->query($sql);

$data = [];
while($row = $result->fetch_assoc()){
    $dep = $row['departement'];
    if(!isset($data[$dep])) $data[$dep] = [];
    $data[$dep][] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Détails par Département</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #f4f6f8;
    margin: 0;
    padding: 20px;
}
h1 {
    text-align: center;
    color: #34495e;
    margin-bottom: 40px;
}
.departement-container {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    padding: 20px;
    margin-bottom: 40px;
}
.departement-container h2 {
    color: #2c3e50;
    margin-bottom: 20px;
    border-bottom: 2px solid #16a085;
    padding-bottom: 5px;
}
table {
    border-collapse: collapse;
    width: 100%;
    margin-bottom: 20px;
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: center;
}
th {
    background: #16a085;
    color: #fff;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
tr:nth-child(even) {
    background: #f9f9f9;
}
.total-row {
    background: #ecf0f1;
    font-weight: bold;
    color: #2c3e50;
}
</style>
</head>
<body>
<h1>Détails par Département</h1>
<?php foreach($data as $dep => $equipements): ?>
<h2>Département : <?= htmlspecialchars($dep) ?></h2>
<table>
<tr>
<th>Type</th><th>Total</th><th>Actif</th><th>En panne</th><th>Inactif</th>
</tr>
<?php 
$totals = ['total'=>0,'actif'=>0,'en_panne'=>0,'inactif'=>0];
foreach($equipements as $eq): 
    $totals['total'] += $eq['total'];
    $totals['actif'] += $eq['actif'];
    $totals['en_panne'] += $eq['en_panne'];
    $totals['inactif'] += $eq['inactif'];
?>
<tr>
<td><?= htmlspecialchars($eq['type']) ?></td>
<td><?= $eq['total'] ?></td>
<td><?= $eq['actif'] ?></td>
<td><?= $eq['en_panne'] ?></td>
<td><?= $eq['inactif'] ?></td>
</tr>
<?php endforeach; ?>
<tr class="total-row">
<td>TOTAL</td>
<td><?= $totals['total'] ?></td>
<td><?= $totals['actif'] ?></td>
<td><?= $totals['en_panne'] ?></td>
<td><?= $totals['inactif'] ?></td>
</tr>
</table>
<?php endforeach; ?>
<button onclick="window.history.back();">
  Annuler
</button>
</body>
</html>
