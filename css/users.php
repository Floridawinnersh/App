<?php
session_start();
if (!isset($_SESSION['id_region'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur connexion : " . $conn->connect_error);

$id_region = $_SESSION['id_region'];

// Nom de la région
$res = $conn->query("SELECT nom_region FROM region WHERE id_region=$id_region");
$region = $res->fetch_assoc()['nom_region'] ?? "Région inconnue";

// Rôles
$roles = $conn->query("SELECT id_role, nom_role FROM role");

// Services
$services = $conn->query("SELECT id_service, nom_service FROM service WHERE id_region=$id_region");

// Structures
$structures = $conn->query("SELECT id_structure, nom_structure FROM structure");

// Départements
$departements = $conn->query("SELECT id_departement, nom_departement FROM departement WHERE id_region=$id_region");

// Utilisateurs de la région
$users = $conn->query("
    SELECT u.id_user, u.username, u.email, r.nom_role, s.nom_service, st.nom_structure, d.nom_departement
    FROM utilisateur u
    LEFT JOIN role r ON u.id_role = r.id_role
    LEFT JOIN service s ON u.id_service = s.id_service
    LEFT JOIN structure st ON u.id_structure = st.id_structure
    LEFT JOIN departement d ON u.id_departement = d.id_departement
    WHERE u.id_region = $id_region
    ORDER BY u.username ASC
");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion Utilisateurs - Région <?= htmlspecialchars($region) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; }
    .sidebar { width: 220px; height: 100vh; position: fixed; top: 0; left: 0; background: #343a40; color: white; padding-top: 20px; }
    .sidebar a { color: white; display: block; padding: 10px; text-decoration: none; }
    .sidebar a:hover { background: #495057; }
    .topbar { margin-left: 220px; background: #fff; padding: 15px; border-bottom: 1px solid #ddd; }
    .container-main { margin-left: 220px; padding: 20px; }
    .card-header { font-weight: bold; }
    .actions button { margin-right: 5px; }
  </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
  <h4 class="text-center">SGPI</h4>
  <a href="dashboard_admin.php">Dashboard</a>
  <a href="equipement_region.php">Équipements Région</a>
  <a href="users_region.php">Utilisateurs Région</a>
  <a href="logout.php">Déconnexion</a>
</div>

<!-- Topbar -->
<div class="topbar">
  <h5>Gestion des Utilisateurs - Région <?= htmlspecialchars($region) ?></h5>
</div>

<div class="container-main">
  <div class="card">
    <div class="card-header d-flex justify-content-between">
      <span>Liste des Utilisateurs Régionaux</span>
      <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addModal">+ Ajouter</button>
    </div>
    <div class="card-body">
      <table id="usersTable" class="table table-striped">
        <thead>
          <tr>
            <th>Nom d'utilisateur</th>
            <th>Email</th>
            <th>Rôle</th>
            <th>Service</th>
            <th>Structure</th>
            <th>Département</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while($u=$users->fetch_assoc()): ?>
          <tr>
            <td><?= $u['username'] ?></td>
            <td><?= $u['email'] ?></td>
            <td><?= $u['nom_role'] ?></td>
            <td><?= $u['nom_service'] ?></td>
            <td><?= $u['nom_structure'] ?></td>
            <td><?= $u['nom_departement'] ?></td>
            <td class="actions">
              <button class="btn btn-warning btn-sm">Modifier</button>
              <button class="btn btn-danger btn-sm">Supprimer</button>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Ajouter -->
<div class="modal fade" id="addModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form method="post" action="save_user_region.php" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Ajouter un Utilisateur</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id_region" value="<?= $id_region ?>">

        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nom d'utilisateur</label>
            <input type="text" name="username" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <div class="col-md-6">
            <label class="form-label">Rôle</label>
            <select name="id_role" class="form-select" required>
              <option value="">-- Sélectionner --</option>
              <?php while($r=$roles->fetch_assoc()): ?>
                <option value="<?= $r['id_role'] ?>"><?= $r['nom_role'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Service</label>
            <select name="id_service" class="form-select">
              <option value="">-- Aucun --</option>
              <?php $services->data_seek(0); while($s=$services->fetch_assoc()): ?>
                <option value="<?= $s['id_service'] ?>"><?= $s['nom_service'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Structure</label>
            <select name="id_structure" class="form-select">
              <option value="">-- Aucune --</option>
              <?php while($st=$structures->fetch_assoc()): ?>
                <option value="<?= $st['id_structure'] ?>"><?= $st['nom_structure'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label">Département</label>
            <select name="id_departement" class="form-select">
              <option value="">-- Aucun --</option>
              <?php while($d=$departements->fetch_assoc()): ?>
                <option value="<?= $d['id_departement'] ?>"><?= $d['nom_departement'] ?></option>
              <?php endwhile; ?>
            </select>
          </div>
        </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="submit" class="btn btn-success">Enregistrer</button>
      </div>
    </form>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function(){
  $('#usersTable').DataTable({
    paging: true,
    lengthChange: false,
    info: false
  });
});
</script>
</body>
</html>
