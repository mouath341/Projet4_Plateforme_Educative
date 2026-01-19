<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// View Toggle: 0 = Actif, 1 = Archivé
$view_archive = isset($_GET['view']) && $_GET['view'] == 'archive' ? 1 : 0;

// 1. CREATE COURSE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_course']) && $role == 'professeur') {
    $titre = trim($_POST['titre']);
    $description = trim($_POST['description']);
    $code = strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 8));
    
    if (!empty($titre)) {
        $stmt = $pdo->prepare("INSERT INTO cours (titre, description, professeur_id, code_invitation, date_creation, archive) VALUES (?, ?, ?, ?, NOW(), 0)");
        $stmt->execute([$titre, $description, $user_id, $code]);
        header("Location: dashboard.php"); exit();
    }
}

// 2. JOIN COURSE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['join_course']) && $role == 'etudiant') {
    $code = trim($_POST['course_code']);
    $stmt = $pdo->prepare("SELECT id FROM cours WHERE code_invitation = ? AND archive = 0");
    $stmt->execute([$code]);
    $course = $stmt->fetch();
    
    if ($course) {
        $stmt_check = $pdo->prepare("SELECT * FROM inscriptions WHERE etudiant_id = ? AND cours_id = ?");
        $stmt_check->execute([$user_id, $course['id']]);
        if (!$stmt_check->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO inscriptions (etudiant_id, cours_id, date_inscription) VALUES (?, ?, NOW())");
            $stmt->execute([$user_id, $course['id']]);
            header("Location: course.php?id=" . $course['id']); exit();
        }
    }
}

// 3. FETCH COURSES
if ($role == 'professeur') {
    $stmt = $pdo->prepare("SELECT * FROM cours WHERE professeur_id = ? AND archive = ? ORDER BY date_creation DESC");
    $stmt->execute([$user_id, $view_archive]);
} else {
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom as prof_nom, u.prenom as prof_prenom 
        FROM cours c 
        JOIN inscriptions i ON c.id = i.cours_id 
        JOIN utilisateurs u ON c.professeur_id = u.id
        WHERE i.etudiant_id = ? AND c.archive = ?
        ORDER BY i.date_inscription DESC
    ");
    $stmt->execute([$user_id, $view_archive]);
}
$my_courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .navbar { background: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e0e0e0; }
        .logo { font-size: 1.5rem; color: #1967d2; font-weight: bold; text-decoration: none; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .container { max-width: 1100px; margin: 40px auto; padding: 0 20px; }
        .action-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .action-btn { background: #1967d2; color: white; border: none; padding: 12px 24px; border-radius: 25px; cursor: pointer; font-weight: bold; }
        .filter-links { margin-bottom: 20px; border-bottom: 1px solid #ddd; }
        .filter-link { display: inline-block; padding: 10px 20px; text-decoration: none; color: #5f6368; font-weight: 500; border-bottom: 3px solid transparent; }
        .filter-link.active { color: #1967d2; border-bottom-color: #1967d2; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; }
        .course-card { background: white; border-radius: 8px; border: 1px solid #e0e0e0; overflow: hidden; height: 260px; display: flex; flex-direction: column; }
        .card-header { background: <?php echo ($view_archive) ? '#5f6368' : '#1967d2'; ?>; padding: 20px; color: white; height: 80px; }
        .card-body { padding: 20px; flex-grow: 1; color: #5f6368; }
        .card-footer { border-top: 1px solid #eee; padding: 15px; text-align: right; }
        .btn-open { text-decoration: none; color: #1967d2; font-weight: bold; text-transform: uppercase; }
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 30px; border-radius: 8px; width: 400px; }
        .form-input { width: 100%; padding: 10px; margin: 10px 0 20px 0; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
    </style>
</head>
<body>

<nav class="navbar">
    <a href="dashboard.php" class="logo">📘 Classroom</a>
    <div class="user-info">
        <a href="notifications.php" style="text-decoration:none; margin-right:15px; font-size:1.2rem;">🔔</a>
        <span><?php echo $_SESSION['role'] == 'professeur' ? '🎓 Prof.' : '🎒'; ?></span>
        <a href="profile.php" style="text-decoration:none; color:#1967d2; font-weight:bold; margin-left:10px;">Mon Profil</a>
        <a href="logout.php" style="margin-left:15px; color:#5f6368; text-decoration:none;">Déconnexion</a>
    </div>
</nav>

<div class="container">
    <div class="action-bar">
        <h2>Mes Cours</h2>
        <?php if ($role == 'professeur' && !$view_archive): ?>
            <button class="action-btn" onclick="document.getElementById('modalCreate').style.display='flex'">+ Créer un cours</button>
        <?php elseif ($role == 'etudiant' && !$view_archive): ?>
            <button class="action-btn" onclick="document.getElementById('modalJoin').style.display='flex'">+ Rejoindre un cours</button>
        <?php endif; ?>
    </div>

    <div class="filter-links">
        <a href="dashboard.php?view=actif" class="filter-link <?php echo !$view_archive?'active':''; ?>">Cours Actifs</a>
        <a href="dashboard.php?view=archive" class="filter-link <?php echo $view_archive?'active':''; ?>">Cours Archivés</a>
    </div>

    <div class="grid">
        <?php foreach ($my_courses as $c): ?>
            <div class="course-card">
                <div class="card-header">
                    <h3 style="margin:0;"><?php echo htmlspecialchars($c['titre']); ?></h3>
                    <small><?php echo $role == 'etudiant' ? htmlspecialchars($c['prof_prenom'] . ' ' . $c['prof_nom']) : 'Code: ' . $c['code_invitation']; ?></small>
                </div>
                <div class="card-body">
                    <p><?php echo htmlspecialchars(substr($c['description'] ?? '', 0, 100)); ?>...</p>
                </div>
                <div class="card-footer">
                    <a href="course.php?id=<?php echo $c['id']; ?>" class="btn-open">Accéder ➜</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div id="modalCreate" class="modal" onclick="if(event.target==this)this.style.display='none'">
    <div class="modal-content">
        <h2>Créer une classe</h2>
        <form method="POST">
            <label>Nom du cours</label>
            <input type="text" name="titre" class="form-input" required>
            <label>Description</label>
            <input type="text" name="description" class="form-input">
            <button type="submit" name="create_course" class="action-btn" style="width:100%">Créer</button>
        </form>
    </div>
</div>

<div id="modalJoin" class="modal" onclick="if(event.target==this)this.style.display='none'">
    <div class="modal-content">
        <h2>Rejoindre un cours</h2>
        <form method="POST">
            <input type="text" name="course_code" class="form-input" required placeholder="Code à 8 caractères">
            <button type="submit" name="join_course" class="action-btn" style="width:100%">Rejoindre</button>
        </form>
    </div>
</div>

</body>
</html>