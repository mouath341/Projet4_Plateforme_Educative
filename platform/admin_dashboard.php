<?php
session_start();
require 'db.php';

// SÉCURITÉ : Accès réservé aux administrateurs uniquement
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

$message = "";

// --- 1. GESTION DES ACTIONS (POST) ---

// Désactivation / Activation d'un utilisateur (Bannissement)
if (isset($_POST['toggle_user'])) {
    $uid = (int)$_POST['user_id'];
    $current_status = (int)$_POST['current_status'];
    $new_status = ($current_status == 1) ? 0 : 1;
    
    $stmt = $pdo->prepare("UPDATE utilisateurs SET actif = ? WHERE id = ?");
    $stmt->execute([$new_status, $uid]);
    $message = "✅ Statut de l'utilisateur mis à jour.";
}

// Archivage / Restauration forcée d'un cours
if (isset($_POST['toggle_course'])) {
    $cid = (int)$_POST['course_id'];
    $current_archive = (int)$_POST['current_archive'];
    $new_archive = ($current_archive == 1) ? 0 : 1;
    
    $stmt = $pdo->prepare("UPDATE cours SET archive = ? WHERE id = ?");
    $stmt->execute([$new_archive, $cid]);
    $message = "✅ État du cours mis à jour.";
}

// Suppression définitive (Utilisateur ou Cours)
if (isset($_POST['delete_user'])) {
    $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
    $stmt->execute([$_POST['user_id']]);
    $message = "🗑️ Utilisateur supprimé.";
}

// --- 2. RÉCUPÉRATION DES STATISTIQUES GLOBALES ---
$total_users = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$total_courses = $pdo->query("SELECT COUNT(*) FROM cours WHERE archive = 0")->fetchColumn();
$total_files = $pdo->query("SELECT COUNT(*) FROM fichiers")->fetchColumn();
$storage_bytes = $pdo->query("SELECT SUM(taille) FROM fichiers")->fetchColumn();
$storage_mb = $storage_bytes ? round($storage_bytes / 1048576, 2) : 0;

// --- 3. LISTES POUR LA SUPERVISION ---
$users = $pdo->query("SELECT * FROM utilisateurs ORDER BY date_creation DESC")->fetchAll();
$courses = $pdo->query("SELECT c.*, u.nom as prof_nom, u.prenom as prof_prenom FROM cours c JOIN utilisateurs u ON c.professeur_id = u.id ORDER BY c.date_creation DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Administration Strict - Classroom</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        nav { background: #202124; padding: 15px 30px; display: flex; align-items: center; justify-content: space-between; color: white; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        
        /* Stats Grid */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 8px; border-left: 5px solid #1967d2; box-shadow: 0 1px 2px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 1.8rem; font-weight: bold; color: #202124; }
        
        /* Table Styles */
        .section-title { border-bottom: 2px solid #ddd; padding-bottom: 10px; margin-top: 40px; color: #3c4043; }
        table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; margin-bottom: 20px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; color: #5f6368; }
        
        /* Badges & Buttons */
        .badge { padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; }
        .bg-active { background: #e6f4ea; color: #137333; }
        .bg-banned { background: #fce8e6; color: #c5221f; }
        .btn-action { padding: 6px 12px; border-radius: 4px; border: none; cursor: pointer; font-weight: bold; font-size: 0.75rem; }
        .btn-toggle { background: #e8f0fe; color: #1967d2; }
        .btn-delete { background: #d93025; color: white; margin-left: 5px; }
    </style>
</head>
<body>

<nav>
    <div style="font-weight:bold; font-size:1.2rem;">🛡️ Supervision Globale</div>
    <div>
        <span>Admin : <?php echo htmlspecialchars($_SESSION['nom']); ?></span>
        <a href="logout.php" style="color:#f28b82; margin-left:15px; text-decoration:none;">Déconnexion</a>
    </div>
</nav>

<div class="container">
    <?php if ($message): ?>
        <div style="background:#323336; color:white; padding:15px; border-radius:8px; margin-bottom:20px;"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Utilisateurs</div>
            <div class="stat-number"><?php echo $total_users; ?></div>
        </div>
        <div class="stat-card" style="border-color: #137333;">
            <div class="stat-label">Cours Actifs</div>
            <div class="stat-number"><?php echo $total_courses; ?></div>
        </div>
        <div class="stat-card" style="border-color: #fbbc04;">
            <div class="stat-label">Fichiers Stockés</div>
            <div class="stat-number"><?php echo $total_files; ?></div>
        </div>
        <div class="stat-card" style="border-color: #ea4335;">
            <div class="stat-label">Stockage</div>
            <div class="stat-number"><?php echo $storage_mb; ?> MB</div>
        </div>
    </div>

    <h2 class="section-title">👥 Gestion des Comptes</h2>
    <table>
        <thead>
            <tr>
                <th>Utilisateur</th>
                <th>Rôle</th>
                <th>Statut</th>
                <th>Dernière Connexion</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($u['prenom'] . ' ' . $u['nom']); ?></strong><br><small><?php echo htmlspecialchars($u['email']); ?></small></td>
                <td><span class="badge"><?php echo ucfirst($u['role']); ?></span></td>
                <td>
                    <span class="badge <?php echo $u['actif'] ? 'bg-active' : 'bg-banned'; ?>">
                        <?php echo $u['actif'] ? 'Actif' : 'Désactivé'; ?>
                    </span>
                </td>
                <td><?php echo $u['derniere_connexion'] ? date('d/m/Y H:i', strtotime($u['derniere_connexion'])) : 'Jamais'; ?></td>
                <td>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <input type="hidden" name="current_status" value="<?php echo $u['actif']; ?>">
                            <button type="submit" name="toggle_user" class="btn-action btn-toggle">
                                <?php echo $u['actif'] ? '🚫 Suspendre' : '✅ Réactiver'; ?>
                            </button>
                        </form>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Action irréversible !');">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                            <button type="submit" name="delete_user" class="btn-action btn-delete">Supprimer</button>
                        </form>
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
                <th>Code</th>
                <th>État</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($courses as $c): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($c['titre']); ?></strong></td>
                <td><?php echo htmlspecialchars($c['prof_prenom'] . ' ' . $c['prof_nom']); ?></td>
                <td><code><?php echo htmlspecialchars($c['code_invitation']); ?></code></td>
                <td><?php echo $c['archive'] ? '📂 Archivé' : '🟢 Actif'; ?></td>
                <td>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="course_id" value="<?php echo $c['id']; ?>">
                        <input type="hidden" name="current_archive" value="<?php echo $c['archive']; ?>">
                        <button type="submit" name="toggle_course" class="btn-action btn-toggle">
                            <?php echo $c['archive'] ? 'Restaurer' : 'Archiver (Forcé)'; ?>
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