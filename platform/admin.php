<?php
session_start();
require 'db.php';

// Security: ONLY ADMINS ALLOWED
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: index.php"); exit(); 
}

$message = "";

// ------------------------------------------
// 1. ACTIONS (POST)
// ------------------------------------------

// A. Create User Manually
if (isset($_POST['create_user'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $role = $_POST['role'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif, date_creation) VALUES (?, ?, ?, ?, ?, 1, NOW())");
        $stmt->execute([$nom, $prenom, $email, $pass, $role]);
        $message = "✅ Utilisateur créé avec succès.";
    } catch (PDOException $e) {
        $message = "❌ Erreur : Cet email est déjà utilisé.";
    }
}

// B. Ban / Unban User
if (isset($_POST['toggle_user'])) {
    $uid = (int)$_POST['user_id'];
    $current = (int)$_POST['current_status'];
    $new = ($current == 1) ? 0 : 1; // Toggle
    
    $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ?");
    $stmt->execute([$new, $uid]);
    $message = "✅ Statut de l'utilisateur mis à jour.";
}

// C. Archive / Restore Course (Force)
if (isset($_POST['toggle_course'])) {
    $cid = (int)$_POST['course_id'];
    $current = (int)$_POST['current_archive'];
    $new = ($current == 1) ? 0 : 1; // Toggle
    
    $stmt = $pdo->prepare("UPDATE cours SET archive = ? WHERE id = ?");
    $stmt->execute([$new, $cid]);
    $message = "✅ Statut du cours mis à jour.";
}

// ------------------------------------------
// 2. FETCH DATA
// ------------------------------------------

// Stats Counters
$nb_users = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$nb_courses = $pdo->query("SELECT COUNT(*) FROM cours")->fetchColumn();
$nb_files = $pdo->query("SELECT COUNT(*) FROM fichiers")->fetchColumn();

// Storage Calculation (Sum of 'taille' in bytes -> Convert to MB)
$total_bytes = $pdo->query("SELECT SUM(taille) FROM fichiers")->fetchColumn();
$total_mb = $total_bytes ? round($total_bytes / 1048576, 2) : 0;

// Fetch Lists
$users = $pdo->query("SELECT * FROM utilisateurs ORDER BY date_creation DESC")->fetchAll();
$courses = $pdo->query("SELECT c.*, u.nom as prof_nom, u.prenom as prof_prenom FROM cours c JOIN utilisateurs u ON c.professeur_id = u.id ORDER BY c.date_creation DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; padding-bottom: 50px; }
        
        .admin-nav { background: #202124; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-weight: bold; font-size: 1.2rem; display: flex; align-items: center; gap: 10px; }
        
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        /* Stats Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 40px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.05); border-top: 4px solid #1967d2; }
        .card h3 { margin: 0 0 10px 0; font-size: 0.9rem; color: #5f6368; text-transform: uppercase; }
        .card .number { font-size: 2.2rem; font-weight: bold; color: #202124; }
        
        /* Tables */
        .section-title { font-size: 1.4rem; color: #202124; margin-bottom: 20px; border-bottom: 2px solid #ddd; padding-bottom: 10px; margin-top: 50px; }
        
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; font-weight: bold; color: #5f6368; text-transform: uppercase; font-size: 0.85rem; }
        tr:last-child td { border-bottom: none; }
        
        /* Badges */
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: bold; text-transform: uppercase; }
        .role-admin { background: #fce8e6; color: #c5221f; }
        .role-prof { background: #e8f0fe; color: #1967d2; }
        .role-student { background: #e6f4ea; color: #137333; }
        
        .status-active { color: #137333; font-weight: bold; }
        .status-banned { color: #d93025; font-weight: bold; }

        /* Actions */
        .btn-action { border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-weight: bold; font-size: 0.8rem; }
        .btn-ban { background: #fce8e6; color: #c5221f; }
        .btn-unban { background: #e6f4ea; color: #137333; }
        .btn-archive { background: #fef7e0; color: #b06000; }
        .btn-restore { background: #e6f4ea; color: #137333; }

        /* Create User Form */
        .create-box { background: white; padding: 25px; border-radius: 8px; border: 1px solid #ddd; margin-bottom: 30px; }
        .form-row { display: flex; gap: 15px; margin-top: 15px; }
        input, select { flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .btn-create { background: #1967d2; color: white; border: none; padding: 10px 20px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        
        .alert { padding: 15px; background: #202124; color: white; margin-bottom: 20px; border-radius: 4px; text-align: center; }
    </style>
</head>
<body>

<nav class="admin-nav">
    <div class="logo">🛡️ Admin Panel</div>
    <div style="display:flex; gap:20px; align-items:center;">
        <span><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></span>
        <a href="logout.php" style="color:#f28b82; text-decoration:none; font-weight:bold;">Déconnexion</a>
    </div>
</nav>

<div class="container">

    <?php if ($message): ?>
        <div class="alert"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="card">
            <h3>Utilisateurs</h3>
            <div class="number"><?php echo $nb_users; ?></div>
        </div>
        <div class="card" style="border-top-color: #137333;">
            <h3>Cours Créés</h3>
            <div class="number"><?php echo $nb_courses; ?></div>
        </div>
        <div class="card" style="border-top-color: #fbbc04;">
            <h3>Fichiers</h3>
            <div class="number"><?php echo $nb_files; ?></div>
        </div>
        <div class="card" style="border-top-color: #ea4335;">
            <h3>Stockage Utilisé</h3>
            <div class="number"><?php echo $total_mb; ?> MB</div>
        </div>
    </div>

    <h2 class="section-title">👥 Gestion des Utilisateurs</h2>

    <div class="create-box">
        <h3 style="margin:0;">+ Ajouter un utilisateur</h3>
        <form method="POST">
            <div class="form-row">
                <input type="text" name="nom" placeholder="Nom" required>
                <input type="text" name="prenom" placeholder="Prénom" required>
                <input type="email" name="email" placeholder="Email" required>
            </div>
            <div class="form-row">
                <input type="password" name="password" placeholder="Mot de passe" required>
                <select name="role">
                    <option value="etudiant">Étudiant</option>
                    <option value="professeur">Professeur</option>
                    <option value="admin">Administrateur</option>
                </select>
                <button type="submit" name="create_user" class="btn-create">Créer</button>
            </div>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Utilisateur</th>
                <th>Email</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td>#<?php echo $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['nom'] . ' ' . $u['prenom']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <?php 
                        $roleClass = 'role-student';
                        if ($u['role'] == 'admin') $roleClass = 'role-admin';
                        if ($u['role'] == 'professeur') $roleClass = 'role-prof';
                        ?>
                        <span class="badge <?php echo $roleClass; ?>"><?php echo ucfirst($u['role']); ?></span>
                    </td>
                    <td>
                        <?php echo $u['actif'] ? '<span class="status-active">Actif</span>' : '<span class="status-banned">Inactif</span>'; ?>
                    </td>
                    <td>
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                <input type="hidden" name="current_status" value="<?php echo $u['actif']; ?>">
                                <button type="submit" name="toggle_user" class="btn-action <?php echo $u['actif'] ? 'btn-ban' : 'btn-unban'; ?>">
                                    <?php echo $u['actif'] ? '🚫 Désactiver' : '✅ Activer'; ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span style="color:#ccc;">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>


    <h2 class="section-title">📚 Supervision des Cours</h2>
    
    <table>
        <thead>
            <tr>
                <th>Cours</th>
                <th>Professeur</th>
                <th>Date</th>
                <th>État</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($courses as $c): ?>
                <tr>
                    <td>
                        <strong><?php echo htmlspecialchars($c['titre']); ?></strong><br>
                        <small style="color:#888;">Code: <?php echo htmlspecialchars($c['code_invitation']); ?></small>
                    </td>
                    <td><?php echo htmlspecialchars($c['prof_nom'] . ' ' . $c['prof_prenom']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($c['date_creation'])); ?></td>
                    <td>
                        <?php echo $c['archive'] ? '<span class="badge" style="background:#eee;">Archivé</span>' : '<span class="badge role-student">Actif</span>'; ?>
                    </td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                            <input type="hidden" name="current_archive" value="<?php echo $c['archive']; ?>">
                            <button type="submit" name="toggle_course" class="btn-action <?php echo $c['archive'] ? 'btn-restore' : 'btn-archive'; ?>">
                                <?php echo $c['archive'] ? '♻️ Restaurer' : '📂 Archiver'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>

</body>
</html>