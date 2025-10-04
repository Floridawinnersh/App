<?php session_start(); if (!isset($_SESSION['id_region'])) { header("Location: inde.php"); exit; } $conn = new mysqli("localhost", "root", "", "sgpi"); if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error); $conn->set_charset("utf8"); $id_region = (int) $_SESSION['id_region']; $id_service= (int) $_SESSION['id_service']; $id_equipement = intval($_POST['id_equipement'] ?? 0); $nom_equipement = trim($_POST['nom_equipement'] ?? ''); $type_equipement = trim($_POST['type_equipement'] ?? ''); $marque_equipement = trim($_POST['marque_equipement'] ?? ''); $utilisateur_equipement= trim($_POST['utilisateur_equipement'] ?? ''); $numero_serie = trim($_POST['numero_serie_equipement'] ?? ''); $serie = trim($_POST['serie_equipement'] ?? ''); $annee = trim($_POST['annee'] ?? ''); $date_entree = trim($_POST['date_entree'] ?? ''); $site = trim($_POST['site_equipement'] ?? ''); $etat = trim($_POST['etat'] ?? ''); $commentaire = trim($_POST['commentaire'] ?? ''); 

// Récupérer l'ID du service
$stmt_service = $conn->prepare("SELECT id_service FROM service WHERE nom_service = ?");
$stmt_service->bind_param("s", $nom_service);
$stmt_service->execute();
$stmt_service->bind_result($id_service);
$stmt_service->fetch();
$stmt_service->close();

// Récupérer l'ID de la région
$stmt_region = $conn->prepare("SELECT id_region FROM region WHERE nom_region = ?");
$stmt_region->bind_param("s", $nom_region);
$stmt_region->execute();
$stmt_region->bind_result($id_region);
$stmt_region->fetch();
$stmt_region->close();

// Si modification
 
 if ($id_equipement > 0) { $stmt = $conn->prepare("UPDATE equipement SET nom_equipement=?, type_equipement=?, marque_equipement=?, utilisateur_equipement=?, numero_serie_equipement=?, serie_equipement=?, annee=?, date_entree=?, site_equipement=?, etat_equipement=?, commentaire=? WHERE id_equipement=? AND id_region=?"); $stmt->bind_param("sssssssssssii", $nom_equipement, $type_equipement, $marque_equipement, $utilisateur_equipement, $numero_serie, $serie, $annee, $date_entree, $site, $etat, $commentaire, $id_equipement, $id_region); $stmt->execute(); $stmt->close(); } // Sinon ajout
 
 else { 
    $stmt = $conn->prepare("INSERT INTO equipement (
  nom_equipement, type_equipement, marque_equipement, utilisateur_equipement,
  numero_serie_equipement, serie_equipement, annee, date_entree,
  site_equipement, etat_equipement, commentaire,
  id_service, id_region, id_departement, id_structure
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL)");

$stmt->bind_param(
  "sssssssssssii",
  $nom_equipement, $type_equipement, $marque_equipement, $utilisateur_equipement,
  $numero_serie, $serie, $annee, $date_entree,
  $site, $etat, $commentaire,
  $id_service, $id_region
);

$stmt->execute();
$stmt->close(); } header("Location: equipement_region.php"); exit; ?>