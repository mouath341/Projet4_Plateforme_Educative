<?php
session_start();
require 'db.php';

// HANDLE REGISTRATION
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role']; // 'professeur' or 'etudiant'

    if (!empty($nom) && !empty($prenom) && !empty($email) && !empty($password)) {
        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert with STRICT columns
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, date_creation) VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $pdo->prepare($sql);
        try {
            $stmt->execute([$nom, $prenom, $email, $hashed_password, $role]);
            $success = "Compte créé ! Connectez-vous.";
        } catch (PDOException $e) {
            $error = "Cet email est déjà utilisé.";
        }
    } else {
        $error = "Tous les champs sont requis.";
    }
}

// HANDLE LOGIN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['mot_de_passe'])) {
        // 1. CHECK IF BANNED
        if ($user['actif'] == 0) {
            $error = "⛔ Ce compte a été désactivé par l'administrateur.";
        } else {
            // 2. LOG IN
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nom'] = $user['nom'];
            $_SESSION['prenom'] = $user['prenom'];
            
            // Update Last Login
            $pdo->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")->execute([$user['id']]);

            // 3. REDIRECT BASED ON ROLE
            if ($user['role'] == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        }
    } else {
        $error = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Classroom</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 350px; text-align: center; }
        .logo { font-size: 2rem; color: #1967d2; font-weight: bold; margin-bottom: 20px; display: block; }
        input, select { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 12px; background: #1967d2; color: white; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; margin-top: 10px; }
        button:hover { background: #1557b0; }
        .switch { margin-top: 20px; font-size: 0.9rem; color: #1967d2; cursor: pointer; text-decoration: underline; }
        .error { color: #d93025; background: #fce8e6; padding: 10px; border-radius: 4px; font-size: 0.9rem; margin-bottom: 15px; }
        .success { color: #137333; background: #e6f4ea; padding: 10px; border-radius: 4px; font-size: 0.9rem; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="card">
    <span class="logo">📘 Classroom</span>

    <?php if (isset($error)): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
    <?php if (isset($success)): ?><div class="success"><?php echo $success; ?></div><?php endif; ?>

    <form id="login-form" method="POST">
        <h2 style="margin-top:0; color:#3c4043;">Connexion</h2>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <button type="submit" name="login">Se connecter</button>
        <div class="switch" onclick="toggleForms()">Pas encore de compte ? Créer un compte</div>
    </form>

    <form id="register-form" method="POST" style="display:none;">
        <h2 style="margin-top:0; color:#3c4043;">Inscription</h2>
        <input type="text" name="nom" placeholder="Nom" required>
        <input type="text" name="prenom" placeholder="Prénom" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <select name="role">
            <option value="etudiant">Étudiant</option>
            <option value="professeur">Professeur</option>
        </select>
        <button type="submit" name="register">S'inscrire</button>
        <div class="switch" onclick="toggleForms()">Déjà un compte ? Se connecter</div>
    </form>
</div>

<script>
    function toggleForms() {
        var login = document.getElementById('login-form');
        var reg = document.getElementById('register-form');
        if (login.style.display === 'none') {
            login.style.display = 'block';
            reg.style.display = 'none';
        } else {
            login.style.display = 'none';
            reg.style.display = 'block';
        }
    }
</script>

</body>
</html>