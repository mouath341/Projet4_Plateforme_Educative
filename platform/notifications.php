<?php
session_start();
require 'db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];

// 1. MARK ALL AS READ (If clicked)
if (isset($_GET['read_all'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET lue = 1 WHERE utilisateur_id = ?");
    $stmt->execute([$user_id]);
    header("Location: notifications.php"); exit();
}

// 2. FETCH NOTIFICATIONS (Matches your new Strict DB)
// We join with 'cours' to get the course color if needed, but simple select is fine too.
$stmt = $pdo->prepare("
    SELECT * FROM notifications 
    WHERE utilisateur_id = ? 
    ORDER BY date_creation DESC
");
$stmt->execute([$user_id]);
$notifs = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Notifications</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; text-decoration: none; color: #5f6368; font-weight: 500; }
        
        .header-box { background: white; padding: 20px; border-radius: 8px 8px 0 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .btn-read { font-size: 0.9rem; color: #1967d2; text-decoration: none; font-weight: bold; }
        .btn-read:hover { text-decoration: underline; }
        
        .notif-list { background: white; border-radius: 0 0 8px 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); overflow: hidden; }
        
        /* Notification Item */
        .notif-item { padding: 20px; border-bottom: 1px solid #eee; display: flex; align-items: flex-start; gap: 15px; text-decoration: none; color: inherit; transition: background 0.2s; }
        .notif-item:hover { background: #f5f8fd; }
        .notif-item.unread { background: #e8f0fe; } /* Blue background for unread items */
        
        .icon-circle { width: 40px; height: 40px; background: #1967d2; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0; }
        
        .content { flex-grow: 1; }
        .type-badge { font-size: 0.75rem; text-transform: uppercase; font-weight: bold; color: #5f6368; margin-bottom: 4px; display: block; letter-spacing: 0.5px; }
        .notif-title { margin: 0 0 5px 0; font-size: 1rem; color: #202124; font-weight: bold; }
        .notif-msg { margin: 0; font-size: 0.9rem; color: #3c4043; line-height: 1.4; }
        .time { font-size: 0.8rem; color: #5f6368; margin-top: 8px; display: block; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="back-link">⬅ Retour au Tableau de bord</a>

    <div class="header-box">
        <h1 style="margin:0; font-size:1.5rem;">🔔 Vos Notifications</h1>
        <?php if (count($notifs) > 0): ?>
            <a href="notifications.php?read_all=1" class="btn-read">Tout marquer comme lu</a>
        <?php endif; ?>
    </div>

    <div class="notif-list">
        <?php if (count($notifs) == 0): ?>
            <div style="padding:40px; text-align:center; color:#999;">
                <p>Aucune notification pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifs as $n): ?>
                <?php 
                    // Choose icon based on type
                    $icon = '📢'; // Default (Annonce)
                    if ($n['type'] == 'devoir') $icon = '📝';
                    if ($n['type'] == 'note') $icon = '💯';
                    if ($n['type'] == 'ressource') $icon = '📎';
                ?>
                <a href="<?php echo htmlspecialchars($n['lien']); ?>" class="notif-item <?php echo $n['lue'] == 0 ? 'unread' : ''; ?>">
                    <div class="icon-circle"><?php echo $icon; ?></div>
                    <div class="content">
                        <span class="type-badge"><?php echo htmlspecialchars($n['type']); ?></span>
                        <h3 class="notif-title"><?php echo htmlspecialchars($n['titre']); ?></h3>
                        <p class="notif-msg"><?php echo htmlspecialchars($n['message']); ?></p>
                        <span class="time"><?php echo date('d/m/Y à H:i', strtotime($n['date_creation'])); ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>