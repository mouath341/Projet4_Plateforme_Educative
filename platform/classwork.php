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

// 2. CREATE ASSIGNMENT (Prof Only)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_assignment']) && $role == 'professeur') {
    $titre = $_POST['titre'];
    $instructions = $_POST['instructions'];
    $date_limite = $_POST['date_limite'];

    $stmt = $pdo->prepare("INSERT INTO devoirs (cours_id, titre, instructions, date_limite, date_creation) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$course_id, $titre, $instructions, $date_limite]);
    header("Location: classwork.php?id=$course_id"); exit();
}

// 3. FETCH ASSIGNMENTS
$stmt = $pdo->prepare("SELECT * FROM devoirs WHERE cours_id = ? ORDER BY date_limite ASC");
$stmt->execute([$course_id]);
$assignments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Travaux - <?php echo htmlspecialchars($course['titre']); ?></title>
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

        /* CREATE FORM */
        .create-box { background: white; padding: 25px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 30px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        input[type="text"], input[type="datetime-local"], textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        textarea { height: 100px; resize: vertical; }
        .btn-create { background: #1967d2; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }

        /* ASSIGNMENT LIST */
        .assignment-card { background: white; padding: 20px; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 15px; display: flex; align-items: center; justify-content: space-between; transition: box-shadow 0.2s; }
        .assignment-card:hover { box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        .icon-circle { width: 45px; height: 45px; background: #e8f0fe; color: #1967d2; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-right: 15px; }
        .info { flex-grow: 1; }
        .info h3 { margin: 0 0 5px 0; font-size: 1.1rem; }
        .info p { margin: 0; color: #5f6368; font-size: 0.9rem; }
        .info a { text-decoration: none; color: #3c4043; }
        .info a:hover { color: #1967d2; }
        
        .date-badge { font-size: 0.85rem; color: #5f6368; }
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
        <a href="#" class="nav-link active">Travaux & Devoirs</a>
        <a href="members.php?id=<?php echo $course_id; ?>" class="nav-link">Personnes</a> <a href="resources.php?id=<?php echo $course_id; ?>" class="nav-link">Ressources</a>
        <a href="grades.php?id=<?php echo $course_id; ?>" class="nav-link">Notes</a>
    </div>

    <?php if ($role == 'professeur'): ?>
    <div class="create-box">
        <h3 style="margin-top:0; color:#1967d2;">+ Créer un devoir</h3>
        <form method="POST">
            <div class="form-group">
                <input type="text" name="titre" placeholder="Titre du devoir" required>
            </div>
            <div class="form-group">
                <textarea name="instructions" placeholder="Instructions..."></textarea>
            </div>
            <div class="form-group">
                <label style="display:block; margin-bottom:5px; color:#5f6368; font-size:0.9rem;">Date limite :</label>
                <input type="datetime-local" name="date_limite" required>
            </div>
            <button type="submit" name="create_assignment" class="btn-create">Assigner</button>
        </form>
    </div>
    <?php endif; ?>

    <?php if (count($assignments) == 0): ?>
        <div style="text-align:center; padding:40px; color:#999;">
            <p>Aucun devoir publié pour le moment.</p>
        </div>
    <?php else: ?>
        <?php foreach ($assignments as $work): ?>
            <div class="assignment-card">
                <div style="display:flex; align-items:center;">
                    <div class="icon-circle">📝</div>
                    <div class="info">
                        <h3>
                            <a href="view_assignment.php?id=<?php echo $work['id']; ?>">
                                <?php echo htmlspecialchars($work['titre']); ?>
                            </a>
                        </h3>
                        <p>Publié le <?php echo date('d/m/Y', strtotime($work['date_creation'])); ?></p>
                    </div>
                </div>
                <div class="date-badge">
                    Pour le : <?php echo date('d/m/Y à H:i', strtotime($work['date_limite'])); ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
</body>
</html>