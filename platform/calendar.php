<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// 1. FETCH DEADLINES BASED ON ROLE
if ($role == 'etudiant') {
    // Student: Show assignments from courses I am ENROLLED in
    $stmt = $pdo->prepare("
        SELECT d.titre, d.date_limite, c.titre as cours_nom 
        FROM devoirs d
        JOIN inscriptions i ON d.cours_id = i.cours_id
        JOIN cours c ON d.cours_id = c.id
        WHERE i.etudiant_id = ? AND d.date_limite >= CURDATE()
        ORDER BY d.date_limite ASC
    ");
    $stmt->execute([$user_id]);
} else {
    // Professor: Show assignments from courses I TEACH
    $stmt = $pdo->prepare("
        SELECT d.titre, d.date_limite, c.titre as cours_nom 
        FROM devoirs d
        JOIN cours c ON d.cours_id = c.id
        WHERE c.professeur_id = ? AND d.date_limite >= CURDATE()
        ORDER BY d.date_limite ASC
    ");
    $stmt->execute([$user_id]);
}
$deadlines = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Calendrier</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .back-link { text-decoration: none; color: #5f6368; font-weight: 500; display: inline-block; margin-bottom: 20px; }
        
        .header { background: white; padding: 20px; border-radius: 8px 8px 0 0; border-bottom: 2px solid #1967d2; display: flex; align-items: center; gap: 10px; }
        .header h2 { margin: 0; color: #1967d2; }
        
        .timeline { background: white; padding: 20px; border-radius: 0 0 8px 8px; border: 1px solid #e0e0e0; border-top: none; }
        
        .event-card { display: flex; gap: 15px; padding: 15px; border-bottom: 1px solid #eee; transition: background 0.2s; }
        .event-card:last-child { border-bottom: none; }
        .event-card:hover { background: #f8f9fa; }
        
        .date-box { background: #e8f0fe; color: #1967d2; padding: 10px; border-radius: 8px; text-align: center; min-width: 60px; }
        .date-day { font-size: 1.2rem; font-weight: bold; display: block; }
        .date-month { font-size: 0.8rem; text-transform: uppercase; }
        
        .event-details h3 { margin: 0 0 5px 0; color: #3c4043; font-size: 1.1rem; }
        .course-tag { background: #f1f3f4; color: #5f6368; padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 500; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="back-link">⬅ Retour au Dashboard</a>

    <div class="header">
        <span style="font-size:1.5rem;">📅</span>
        <h2>Devoirs à venir</h2>
    </div>

    <div class="timeline">
        <?php if (count($deadlines) == 0): ?>
            <div style="text-align:center; padding:40px; color:#999;">
                <p>Aucun devoir à venir pour le moment ! 🎉</p>
            </div>
        <?php else: ?>
            <?php foreach ($deadlines as $d): 
                $date_obj = strtotime($d['date_limite']);
            ?>
            <div class="event-card">
                <div class="date-box">
                    <span class="date-day"><?php echo date('d', $date_obj); ?></span>
                    <span class="date-month"><?php echo date('M', $date_obj); ?></span>
                </div>
                <div class="event-details">
                    <h3><?php echo htmlspecialchars($d['titre']); ?></h3>
                    <span class="course-tag"><?php echo htmlspecialchars($d['cours_nom']); ?></span>
                    <span style="color:#d93025; font-size:0.9rem; margin-left:10px;">
                        ⏰ <?php echo date('H:i', $date_obj); ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>

</body>
</html>