<?php
$conn = new mysqli("localhost","root","","sgpi");
if($conn->connect_error) die("Erreur : ".$conn->connect_error);

$sql = "
SELECT s.nom_structure AS structure,
       e.type_equipement AS type,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='actif' THEN 1 ELSE 0 END) AS actif,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='en panne' THEN 1 ELSE 0 END) AS en_panne,
       SUM(CASE WHEN LOWER(TRIM(e.etat_equipement))='inactif' THEN 1 ELSE 0 END) AS inactif,
       COUNT(*) AS total
FROM equipement e
LEFT JOIN structure s ON e.id_structure=s.id_structure
WHERE e.id_region IS NULL
GROUP BY s.nom_structure, e.type_equipement
ORDER BY s.nom_structure, e.type_equipement
";

$result = $conn->query($sql);

$data = [];
while($row = $result->fetch_assoc()){
    $str = $row['structure'];
    if(!isset($data[$str])) $data[$str] = [];
    $data[$str][] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Détails par Structure</title>
<style>
table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
th, td { border: 1px solid #ccc; padding: 8px; text-align: center; }
th { background: #16a085; color: #fff; }
tr:nth-child(even){ background: #f7f7f7; }
.total-row { background: #dfe6e9; font-weight: bold; }
h2 { color: #16a085; margin-top: 30px; }
</style>
</head>
<body>
<h1>Détails par Structure (sans Région)</h1>
<?php foreach($data as $str => $equipements): ?>
<h2>Structure : <?= htmlspecialchars($str) ?></h2>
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
