<?php

// Informations de connexion à la base de données
$host = "localhost";          // Serveur MySQL
$user = "root";               // Nom d'utilisateur MySQL
$password = "";               // Mot de passe MySQL
$database = "sgpi"; // Nom de ta base

// Création de la connexion
$conn = mysqli_connect($host, $user, $password, $database);

// Vérifier la connexion
if (!$conn) {
    die("Connexion échouée : " . mysqli_connect_error());
}

// Définir le jeu de caractères UTF-8 pour éviter les problèmes d’accents
mysqli_set_charset($conn, "utf8");
?>


$search = trim($_GET['search'] ?? '');
$date_start = $_GET['date_start'] ?? '';
$date_end   = $_GET['date_end'] ?? '';
$etat       = trim($_GET['etat'] ?? '');

$where = "1"; $params=[]; $types="";

if ($search !== "") {
  $where .= " AND (
    e.nom_equipement LIKE ?
    OR e.type_equipement LIKE ?
    OR e.etat_equipement LIKE ?
    OR e.site_equipement LIKE ?
    OR e.marque_equipement LIKE ?
    OR s.nom_service LIKE ?
    OR r.nom_region LIKE ?
    OR d.nom_departement LIKE ?
    OR st.nom_structure LIKE ?
  )";
  $like = "%$search%";
  array_push($params, $like,$like,$like,$like,$like,$like,$like,$like,$like);
  $types .= "sssssssss";
}
if ($date_start && $date_end) { $where.=" AND e.date_entree BETWEEN ? AND ?"; $params[]=$date_start; $params[]=$date_end; $types.="ss"; }
elseif ($date_start) { $where.=" AND e.date_entree >= ?"; $params[]=$date_start; $types.="s"; }
elseif ($date_end) { $where.=" AND e.date_entree <= ?"; $params[]=$date_end; $types.="s"; }
if ($etat) { $where.=" AND e.etat_equipement = ?"; $params[]=$etat; $types.="s"; }

$sql = "SELECT 
          e.id_equipement, e.nom_equipement, e.type_equipement, e.etat_equipement,
          s.nom_service, r.nom_region, d.nom_departement, st.nom_structure,
          e.utilisateur_equipement, e.site_equipement, e.marque_equipement, e.date_entree
        FROM Equipement e
        LEFT JOIN Service s ON s.id_service=e.id_service
        LEFT JOIN Region r ON r.id_region=e.id_region
        LEFT JOIN Departement d ON d.id_departement=e.id_departement
        LEFT JOIN Structure st ON st.id_structure=e.id_structure
        WHERE $where
        ORDER BY e.date_entree DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=equipements.csv");
$out = fopen("php://output", "w");
fputcsv($out, ["ID","Nom","Type","État","Service","Région","Département","Structure","Utilisateur","Site","Marque","Date entrée"], ';');

while ($row = $res->fetch_assoc()) {
  fputcsv($out, [
    $row['id_equipement'], $row['nom_equipement'], $row['type_equipement'], $row['etat_equipement'],
    $row['nom_service'], $row['nom_region'], $row['nom_departement'], $row['nom_structure'],
    $row['utilisateur_equipement'], $row['site_equipement'], $row['marque_equipement'], $row['date_entree']
  ], ';');
}
fclose($out);
