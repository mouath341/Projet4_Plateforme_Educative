<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. FETCH COURSE INFO
$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) die("Cours introuvable.");

// 2. HANDLE FILE UPLOAD (Prof Only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['resource_file']) && $role == 'professeur') {
    $titre = trim($_POST['titre']);
    
    // Upload Logic
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir);
    
    $file_name = time() . "_res_" . basename($_FILES['resource_file']['name']);
    $target_path = $upload_dir . $file_name;
    
    if (move_uploaded_file($_FILES['resource_file']['tmp_name'], $target_path)) {
        // NOTICE: Backticks added around column names to force recognition
        $stmt = $pdo->prepare("INSERT INTO ressources (`cours_id`, `titre`, `chemin_fichier`, `date_ajout`) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$course_id, $titre, $file_name]);
        header("Location: resources.php?id=$course_id"); exit();
    }
}

// 3. HANDLE DELETION (Prof Only)
if (isset($_GET['delete']) && $role == 'professeur') {
    $res_id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM ressources WHERE id = ? AND cours_id = ?");
    $stmt->execute([$res_id, $course_id]);
    header("Location: resources.php?id=$course_id"); exit();
}

// 4. FETCH RESOURCES
$stmt = $pdo->prepare("SELECT * FROM ressources WHERE cours_id = ? ORDER BY date_ajout DESC");
$stmt->execute([$course_id]);
$resources = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ressources - <?php echo htmlspecialchars($course['titre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; text-decoration: none; color: #5f6368; font-weight: 500; }
        
        /* HEADER & NAV */
        .hero { background: #1967d2; color: white; padding: 30px; border-radius: 8px 8px 0 0; }
        .hero h1 { margin: 0; font-size: 2rem; }
        
        .nav-bar { background: white; padding: 0 20px; border-radius: 0 0 8px 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 25px; display: flex; gap: 30px; border: 1px solid #e0e0e0; border-top: none; }
        .nav-link { text-decoration: none; color: #5f6368; font-weight: 500; padding: 20px 0; border-bottom: 3px solid transparent; }
        .nav-link:hover { color: #1967d2; background: #f5f8fd; }
        .nav-link.active { color: #1967d2; border-bottom-color: #1967d2; font-weight: bold; }

        /* UPLOAD BOX */
        .upload-box { background: white; padding: 25px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .input-group { margin-bottom: 15px; }
        input[type="text"] { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn-upload { background: #1967d2; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }

        /* RESOURCE LIST */
        .resource-card { background: white; padding: 15px 20px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; transition: background 0.2s; }
        .resource-card:hover { background: #f8f9fa; }
        
        .res-icon { width: 40px; height: 40px; background: #e8f0fe; color: #1967d2; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; margin-right: 15px; }
        .res-info { flex-grow: 1; }
        .res-title { font-weight: bold; color: #3c4043; text-decoration: none; font-size: 1.05rem; }
        .res-title:hover { color: #1967d2; text-decoration: underline; }
        .res-date { font-size: 0.85rem; color: #5f6368; display: block; margin-top: 3px; }
        
        .btn-delete { color: #d93025; text-decoration: none; font-size: 1.2rem; padding: 5px; }
        .btn-delete:hover { background: #fce8e6; border-radius: 50%; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="back-link">⬅ Retour au Tableau de bord</a>

    <div class="hero">
        <h1><?php echo htmlspecialchars($course['titre']); ?></h1>
    </div>

    <div class="nav-bar">
        <a href="course.php?id=<?php echo $course_id; ?>" class="nav-link">Flux</a>
        <a href="classwork.php?id=<?php echo $course_id; ?>" class="nav-link">Travaux & Devoirs</a>
        <a href="members.php?id=<?php echo $course_id; ?>" class="nav-link">Personnes</a> <a href="#" class="nav-link active">Ressources</a>
        <a href="grades.php?id=<?php echo $course_id; ?>" class="nav-link">Notes</a>
    </div>

    <?php if ($role == 'professeur'): ?>
    <div class="upload-box">
        <h3 style="margin-top:0; color:#1967d2;">📂 Ajouter un document</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="input-group">
                <input type="text" name="titre" placeholder="Titre du document (ex: Slides Chapitre 1)" required>
            </div>
            <div class="input-group">
                <input type="file" name="resource_file" required>
            </div>
            <button type="submit" class="btn-upload">Mettre en ligne</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (count($resources) == 0): ?>
        <div style="text-align:center; padding:40px; color:#999;">
            <p>Aucune ressource disponible pour ce cours.</p>
        </div>
    <?php else: ?>
        <?php foreach ($resources as $res): ?>
            <div class="resource-card">
                <div style="display:flex; align-items:center;">
                    <div class="res-icon">📄</div>
                    <div class="res-info">
                        <a href="uploads/<?php echo $res['chemin_fichier']; ?>" class="res-title" download>
                            <?php echo htmlspecialchars($res['titre']); ?>
                        </a>
                        <span class="res-date">Ajouté le <?php echo date('d/m/Y', strtotime($res['date_ajout'])); ?></span>
                    </div>
                </div>
                
                <?php if ($role == 'professeur'): ?>
                    <a href="resources.php?id=<?php echo $course_id; ?>&delete=<?php echo $res['id']; ?>" 
                       class="btn-delete" title="Supprimer" onclick="return confirm('Voulez-vous vraiment supprimer ce fichier ?');">
                       🗑
                    </a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>

</body>
</html>