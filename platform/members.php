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

// 2. FETCH TEACHER
$stmt = $pdo->prepare("SELECT nom, prenom, email FROM utilisateurs WHERE id = ?");
$stmt->execute([$course['professeur_id']]);
$teacher = $stmt->fetch();

// 3. FETCH STUDENTS
$stmt = $pdo->prepare("
    SELECT u.nom, u.prenom, u.email 
    FROM inscriptions i 
    JOIN utilisateurs u ON i.etudiant_id = u.id 
    WHERE i.cours_id = ? 
    ORDER BY u.nom ASC
");
$stmt->execute([$course_id]);
$students = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Personnes - <?php echo htmlspecialchars($course['titre']); ?></title>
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

        /* SECTIONS */
        .section-title { color: #1967d2; font-size: 1.8rem; margin-bottom: 10px; padding-bottom: 10px; border-bottom: 1px solid #1967d2; display: flex; justify-content: space-between; align-items: center; }
        .count { font-size: 1rem; color: #5f6368; font-weight: normal; }

        .person-card { background: white; padding: 15px 20px; border-bottom: 1px solid #e0e0e0; display: flex; align-items: center; }
        .person-card:last-child { border-bottom: none; }
        
        .avatar { width: 40px; height: 40px; background: #1967d2; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; margin-right: 15px; }
        .name { font-weight: 500; color: #3c4043; font-size: 1rem; }
        .email { margin-left: auto; color: #5f6368; font-size: 0.9rem; font-style: italic; }

        .list-box { background: white; border-radius: 8px; border: 1px solid #e0e0e0; margin-bottom: 40px; }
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
        <a href="#" class="nav-link active">Personnes</a> <a href="resources.php?id=<?php echo $course_id; ?>" class="nav-link">Ressources</a>
        <a href="grades.php?id=<?php echo $course_id; ?>" class="nav-link">Notes</a>
    </div>

    <h2 class="section-title">Enseignants</h2>
    <div class="list-box">
        <div class="person-card">
            <div class="avatar" style="background:#e37400;"><?php echo strtoupper(substr($teacher['prenom'],0,1)); ?></div>
            <span class="name"><?php echo htmlspecialchars($teacher['prenom'] . ' ' . $teacher['nom']); ?></span>
            <span class="email">Professeur</span>
        </div>
    </div>

    <h2 class="section-title">
        Élèves
        <span class="count"><?php echo count($students); ?> élèves</span>
    </h2>
    
    <div class="list-box">
        <?php if (count($students) == 0): ?>
            <div style="padding:20px; color:#999; text-align:center;">Aucun élève inscrit.</div>
        <?php else: ?>
            <?php foreach ($students as $stu): ?>
                <div class="person-card">
                    <div class="avatar"><?php echo strtoupper(substr($stu['prenom'],0,1)); ?></div>
                    <span class="name"><?php echo htmlspecialchars($stu['prenom'] . ' ' . $stu['nom']); ?></span>
                    <?php if ($role == 'professeur'): ?>
                        <span class="email"><?php echo htmlspecialchars($stu['email']); ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

</body>
</html>