<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "sgpi");
if ($conn->connect_error) {
    die("Erreur : " . $conn->connect_error);
}
mysqli_set_charset($conn, "utf8");

$error = ""; // Message d'erreur par défaut

// Vérification si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    }

   
      if (!empty($username) && !empty($password)) {
        // Récupérer utilisateur avec les clés étrangères
        $sql = "SELECT u.*, r.nom_role, rg.nom_region, d.nom_departement, s.nom_structure, sv.nom_service
                FROM utilisateur u
                INNER JOIN role r ON u.id_role = r.id_role
                LEFT JOIN region rg ON u.id_region = rg.id_region
                LEFT JOIN departement d ON u.id_departement = d.id_departement
                LEFT JOIN structure s ON u.id_structure = s.id_structure
                LEFT JOIN service sv ON u.id_service = sv.id_service
                WHERE u.username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Vérifier le mot de passe
            if (password_verify($password, $user['password'])) {
                // Stocker les infos en session
                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['nom_role'];
                $_SESSION['id_role'] = $user['id_role'];
                $_SESSION['id_region'] = $user['id_region'];
                $_SESSION['id_departement'] = $user['id_departement'];
                $_SESSION['id_structure'] = $user['id_structure'];
                $_SESSION['id_service'] = $user['id_service'];

                // Redirection selon rôle et clés étrangères
                if ($_SESSION['role'] === 'SuperAdmin') {
                    header("Location: dashboard.php");
                    exit;
                }

                if ($_SESSION['role'] === 'Admin') {
                    if (!is_null($_SESSION['id_region']) && !is_null($_SESSION['id_service']) && is_null($_SESSION['id_departement'])) {
                        header("Location: admin_regional.php");
                        exit;
                    } elseif (!is_null($_SESSION['id_departement']) && !is_null($_SESSION['id_service'])) {
                        header("Location: admin_departemental.php");
                        exit;
                    } elseif (!is_null($_SESSION['id_structure'])) {
                        header("Location: admin_structure.php");
                        exit;
                    } else {
                        header("Location: admin_dashboard.php");
                        exit;
                    }
                }

                // Utilisateur standard
                header("Location: users.php");
                exit;

            } else {
                $error = "Nom d'utilisateur ou mot de passe incorrect";
            }
        } else {
            $error = "Nom d'utilisateur ou mot de passe incorrect";
        }
    } else {
        $error = "Veuillez remplir tous les champs";
    }

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Plateforme de Délégation</title>
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #77d1efff;
            color: #000000ff;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .login-box {
            background: linear-gradient( #77d1efff, #11db5f9f);
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.3);
            width: 380px;
        }

        h2 {
            margin-bottom: 10px;
            text-align: center;
        }

        .description {
            text-align: center;
            font-size: 14px;
            margin-bottom: 20px;
            color: #eee;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: none;
            border-radius: 8px;
        }

        button {
            width: 105%;
            padding: 12px;
            background-color: #2980b9;
            border: none;
            border-radius: 8px;
            color: #fff;
            font-weight: bold;
            cursor: pointer;
            margin-top: 25px;
        }

        button:hover {
            background-color: #5f6161ff;
        }

        .links {
            margin-top: 10px;
            text-align: center;
            font-size: 13px;
        }

        .links a {
            color: #ecf0f1;
            text-decoration: underline;
        }

        .footer {
            margin-top: 25px;
            text-align: center;
            font-size: 11px;
            color: #181717ff;
        }

        .error-message {
            background: rgba(255, 0, 0, 0.1);
            color: #ff4d4d;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>Bienvenue</h2>
        <div class="description">
            Accédez à votre espace personnel de gestion de vos équipements.
        </div>
        <?php if (!empty($error)): ?>
            <div class="error-message"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <label>Username :</label><br>
            <input type="text" name="username" required placeholder="Entrez votre username"><br><br>

            <label>Password :</label><br>
            <input type="password" name="password" required placeholder="Entrez votre mot de passe"><br><br>

            <button type="submit">Se connecter ✅</button>
        </form>
        <div class="links">
            <span>🔐 Votre mot de passe vous est fourni par l’administrateur de votre structure.</span>
        </div>
        <div class="footer">
            © 2025 Plateforme de Délégation. <br>
            À propos : Solution numérique pour une gestion simplifiée et collaborative des équipes et des missions.
        </div>
    </div>
</body>
</html>
