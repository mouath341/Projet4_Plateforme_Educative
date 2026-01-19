<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$role = $_SESSION['role'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($role !== 'professeur') { header("Location: course.php?id=$course_id"); exit(); }

// 1. FETCH COURSE
$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();
if (!$course) die("Cours introuvable.");

// 2. UPDATE INFO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_course'])) {
    $stmt = $pdo->prepare("UPDATE cours SET titre = ?, description = ? WHERE id = ?");
    $stmt->execute([trim($_POST['titre']), trim($_POST['description']), $course_id]);
    header("Location: settings.php?id=$course_id&success=1"); exit();
}

// 3. ARCHIVE / RESTORE (Boolean Logic)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['toggle_archive'])) {
    $new_status = ($course['archive'] == 0) ? 1 : 0; // Toggle 0 <-> 1
    $stmt = $pdo->prepare("UPDATE cours SET archive = ? WHERE id = ?");
    $stmt->execute([$new_status, $course_id]);
    header("Location: dashboard.php"); exit();
}

// 4. DELETE
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_course'])) {
    $stmt = $pdo->prepare("DELETE FROM cours WHERE id = ?");
    $stmt->execute([$course_id]);
    header("Location: dashboard.php"); exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramètres</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 800px; margin: 30px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        input, textarea { width: 100%; padding: 10px; margin-bottom: 20px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .btn-save { background: #1967d2; color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-archive { background: #fbbc04; color: #202124; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-restore { background: #137333; color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-delete { background: #d93025; color: white; padding: 10px 20px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        h2 { color: #1967d2; border-bottom: 2px solid #eee; padding-bottom: 10px; }
    </style>
</head>
<body>

<div class="container">
    <a href="course.php?id=<?php echo $course_id; ?>" style="text-decoration:none; color:#5f6368; font-weight:bold;">⬅ Retour au cours</a>
    
    <?php if (isset($_GET['success'])): ?><div style="color:green; margin:10px 0;">✅ Mis à jour !</div><?php endif; ?>

    <h2>Paramètres du cours</h2>
    <form method="POST">
        <label>Titre</label>
        <input type="text" name="titre" value="<?php echo htmlspecialchars($course['titre']); ?>" required>
        <label>Description</label>
        <textarea name="description" rows="4"><?php echo htmlspecialchars($course['description']); ?></textarea>
        <button type="submit" name="update_course" class="btn-save">Enregistrer</button>
    </form>

    <h2 style="color:#b06000; margin-top:40px;">Zone Archivage</h2>
    <form method="POST">
        <p>Statut actuel : <strong><?php echo $course['archive'] ? 'Archivé' : 'Actif'; ?></strong></p>
        <button type="submit" name="toggle_archive" class="<?php echo $course['archive'] ? 'btn-restore' : 'btn-archive'; ?>">
            <?php echo $course['archive'] ? '♻️ Restaurer le cours' : '📂 Archiver le cours'; ?>
        </button>
    </form>

    <h2 style="color:#c5221f; margin-top:40px;">Zone Danger</h2>
    <form method="POST" onsubmit="return confirm('Supprimer définitivement ?');">
        <button type="submit" name="delete_course" class="btn-delete">🗑 Supprimer ce cours</button>
    </form>
</div>

</body>
</html>