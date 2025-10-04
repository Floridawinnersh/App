<?php
session_start();
if (!isset($_SESSION['id_structure'])) {
    header("Location: inde.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) die("Erreur de connexion : " . $conn->connect_error);

$id_structure = $_SESSION['id_structure'];

// Récupérer le nom de la structure
$stmt = $conn->prepare("SELECT nom_structure FROM structure WHERE id_structure = ?");
$stmt->bind_param("i", $id_structure);
$stmt->execute();
$stmt->bind_result($nom_structure);
$stmt->fetch();
$stmt->close();

// Récupérer les utilisateurs liés à la structure
$sql = "SELECT u.id_user, u.username, r.nom_role, s.nom_structure
        FROM utilisateur u
        LEFT JOIN role r ON u.id_role = r.id_role
        LEFT JOIN structure s ON u.id_structure = s.id_structure
        WHERE u.id_structure = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_structure);
$stmt->execute();
$result = $stmt->get_result();

$users = [];
while ($row = $result->fetch_assoc()) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gérer Utilisateurs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
        body{background:#f4f6f9;}

        /* Sidebar */
        .sidebar{width:250px;background:#2f3e46;color:#fff;position:fixed;height:100vh;display:flex;flex-direction:column;}
        .sidebar h2{text-align:center;margin:20px 0;font-size:22px;color:#fff;}
        .sidebar a{padding:15px 20px;color: #dcdcdc;text-decoration:none;display:flex;align-items:center;gap:10px;transition:0.3s;}
        .sidebar a:hover{background: #0db585ff;color:#fff;}

        /* Topbar */
        .topbar{margin-left:250px;background:#1abc9c;padding:15px 20px;display:flex;justify-content:space-between;align-items:center;
                box-shadow:0 2px 5px rgba(0,0,0,0.1);position:sticky;top:0;z-index:10;}
        .topbar div{font-weight:500;}

        /* Main */
        .main{margin-left:250px;padding:20px;}
        h2{margin-bottom:20px;color:#2f3e46;}

        /* Search box */
        .search-box{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;}
        .search-box input{padding:10px;border-radius:8px;border:1px solid #ccc;flex:1;}

        /* Table */
        table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden;
              box-shadow:0 2px 5px rgba(0,0,0,0.1);}
        th,td{padding:12px;text-align:left;border-bottom:1px solid #eee;}
        th{background:#354f52;color:#fff;}
        tr:hover{background:#f9f9f9;}

        /* Actions boutons */
        .action-buttons {display:flex;gap:10px;}
        .btn-action{padding:6px 12px;border:none;border-radius:6px;color:#fff;cursor:pointer;font-size:14px;transition:0.3s;}
        .btn-edit{background:#27ae60;}
        .btn-edit:hover{background:#219150;}
        .btn-delete{background:#c0392b;}
        .btn-delete:hover{background:#a83226;}

        /* Formulaire de modification */
        #editForm {
            display:none;
            margin-top:20px;
            padding:20px;
            background:#fff;
            border-radius:8px;
            box-shadow:0 2px 5px rgba(0,0,0,0.1);
        }
        #editForm h3{margin-bottom:15px;color:#2f3e46;}
        #editForm input, #editForm select {
            width:100%;padding:10px;margin-bottom:12px;border:1px solid #ccc;border-radius:6px;
        }
        #editForm button {
            background:#27ae60;color:#fff;padding:10px 16px;border:none;border-radius:6px;cursor:pointer;
        }
        #editForm button:hover{background:#219150;}
       .alert {
    padding: 12px 14px;
    margin-bottom: 20px;
    border-radius: 6px;
    font-weight: 500;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
    max-height:200px;
    overflow:hidden;
    opacity:1;
    transition: opacity 0.5s ease, max-height 0.5s ease, margin 0.5s ease;
    
   
}
.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.danger  { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.warning { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

/* Bouton fermer */
.alert-close{
    background:transparent;
    border:none;
    font-size:18px;
    line-height:1;
    cursor:pointer;
    color:inherit;
    padding:4px 8px;
    border-radius:4px;
    
}
.alert-close:hover{ background:rgba(0,0,0,0.05); }
/* Style normal des liens */
a {
  text-decoration: none;
  color: #333;
  padding: 10px 15px;
  display: inline-block;
}

/* Style du lien actif */
a.active {
  background-color: #11e29cff; /* Bleu par exemple */
  color: #fff;               /* Texte en blanc */
  border-radius: 5px;
}

/* Optionnel : effet hover */
a:hover {
  background-color: #19daaaff;
  color: #fff;
}



    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <h2>Admin Structure</h2>
        <a href="admin_structure.php"><i class="fa fa-home"></i> Dashboard</a>
        <a href="gerer_equipements.php"><i class="fa fa-cogs"></i> Gérer Équipements</a>
        <a href="gerer_utilisateurs.php" class="active"><i class="fa fa-users"></i> Gérer Utilisateurs</a>
        <a href="profil.php"><i class="fa fa-user"></i> Profil</a>
        <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Déconnexion</a>
    </div>

    <!-- Topbar -->
    <div class="topbar">
        <div>Bienvenue, <?= htmlspecialchars($nom_structure) ?></div>
        <div><i class="fa fa-bell"></i> Notifications</div>
    </div>

    <!-- Main -->
    <div class="main">
       <?php if (isset($_GET['success'])): ?>
    <div class="alert success">
        <span>✅ Utilisateur mis à jour avec succès.</span>
        <button class="alert-close" aria-label="fermer">&times;</button>
    </div>
<?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert danger">
        <span>🗑️ Utilisateur supprimé avec succès.</span>
        <button class="alert-close" aria-label="fermer">&times;</button>
    </div>
<?php elseif (isset($_GET['error'])): ?>
    <div class="alert warning">
        <span>⚠️ Une erreur est survenue, réessayez.</span>
        <button class="alert-close" aria-label="fermer">&times;</button>
    </div>
<?php endif; ?>


        <h2>Liste des utilisateurs</h2>

        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Rechercher par nom, structure ou rôle...">
        </div>

        <table id="userTable">
            <thead>
                <tr>
                    <th>Nom d'utilisateur</th>
                    <th>Mot de passe</th>
                    <th>Structure</th>
                    <th>Rôle</th>
                    <th style="width:200px">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td>••••••••</td> <!-- Mot de passe masqué -->
                        <td><?= htmlspecialchars($user['nom_structure']) ?></td>
                        <td><?= htmlspecialchars($user['nom_role']) ?></td>
                        <td class="action-buttons">
                            <button class="btn-action btn-edit" 
                                onclick="showEditForm(<?= $user['id_user'] ?>,'<?= htmlspecialchars($user['username'],ENT_QUOTES) ?>')">
                                <i class="fa fa-edit"></i> Modifier
                            </button>
                            <button class="btn-action btn-delete" onclick="deleteUser(<?= $user['id_user'] ?>)">
                                <i class="fa fa-trash"></i> Supprimer
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" style="text-align:center;color:#888;">Aucun utilisateur trouvé.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Formulaire caché -->
        <div id="editForm">
            <h3>Modifier l'utilisateur</h3>
            <form action="update_user.php" method="POST">
                <input type="hidden" id="edit_id" name="id_user">
                <label>Nom d'utilisateur</label>
                <input type="text" id="edit_username" name="username" required>

                <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
                <div style="position:relative;">
                    <input type="password" id="edit_password" name="password">
                    <i class="fa fa-eye" id="togglePassword"
                       style="position:absolute;right:10px;top:50%;transform:translateY(-50%);
                              cursor:pointer;color:#555;"></i>
                </div>

                <button type="submit">Enregistrer</button>
            </form>
        </div>
    </div>

    <script>
        // Recherche
        const searchInput = document.getElementById('searchInput');
        searchInput.addEventListener('keyup', function(){
            let filter = this.value.toLowerCase();
            let rows = document.querySelectorAll("#userTable tbody tr");
            rows.forEach(row=>{
                let text = row.innerText.toLowerCase();
                row.style.display = text.includes(filter) ? "" : "none";
            });
        });

        // Montrer formulaire de modification
        function showEditForm(id, username){
            document.getElementById("editForm").style.display = "block";
            document.getElementById("edit_id").value = id;
            document.getElementById("edit_username").value = username;
            document.getElementById("edit_password").value = ""; // champ vide
            window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' });
        }

        // Supprimer utilisateur
        function deleteUser(id){
            if(confirm("Voulez-vous vraiment supprimer cet utilisateur ?")){
                window.location.href = 'delete_user.php?id=' + id;
            }
        }

        // Toggle mot de passe visible/masqué
        document.getElementById("togglePassword").addEventListener("click", function() {
            const pwField = document.getElementById("edit_password");
            if (pwField.type === "password") {
                pwField.type = "text";
                this.classList.remove("fa-eye");
                this.classList.add("fa-eye-slash");
            } else {
                pwField.type = "password";
                this.classList.remove("fa-eye-slash");
                this.classList.add("fa-eye");
            }
        });
    </script>
    <script>
    
    // Auto-hide alerts after 5 seconds, with transition; allow manual close.
document.addEventListener('DOMContentLoaded', function() {
    const ALERT_TIMEOUT = 5000; // ms

    document.querySelectorAll('.alert').forEach(alert => {
        // Auto close after timeout
        const timer = setTimeout(() => hideAlert(alert), ALERT_TIMEOUT);

        // Manual close
        const btn = alert.querySelector('.alert-close');
        if (btn) {
            btn.addEventListener('click', () => {
                clearTimeout(timer);
                hideAlert(alert);
            });
        }
    });

    function hideAlert(el) {
        // smooth collapse
        el.style.opacity = '0';
        el.style.maxHeight = '0';
        el.style.marginBottom = '0';
        // remove from DOM after transition
        setTimeout(() => {
            if (el && el.parentNode) el.parentNode.removeChild(el);
        }, 600);
    }
});
</script>

</body>
</html>
