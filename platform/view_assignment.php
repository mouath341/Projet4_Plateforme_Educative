<?php
// Enable error reporting to diagnose future white screens
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$devoir_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. FETCH ASSIGNMENT DETAILS
$stmt = $pdo->prepare("SELECT * FROM devoirs WHERE id = ?");
$stmt->execute([$devoir_id]);
$devoir = $stmt->fetch();
if (!$devoir) die("Devoir introuvable.");

// 2. HANDLE STUDENT SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['student_file']) && $role == 'etudiant') {
    $stmt = $pdo->prepare("SELECT id FROM soumissions WHERE devoir_id = ? AND etudiant_id = ?");
    $stmt->execute([$devoir_id, $user_id]);
    
    if (!$stmt->fetch()) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_name = time() . "_etu_" . basename($_FILES['student_file']['name']);
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['student_file']['tmp_name'], $target_path)) {
            // Determine status (submitted vs late)
            $statut = (strtotime(date('Y-m-d H:i:s')) > strtotime($devoir['date_limite'])) ? 'en_retard' : 'soumis';

            $pdo->beginTransaction();
            // Using strict columns from image_5a6b25
            $stmt = $pdo->prepare("INSERT INTO soumissions (devoir_id, etudiant_id, statut, date_soumission, date_creation) VALUES (?, ?, ?, NOW(), NOW())");
            $stmt->execute([$devoir_id, $user_id, $statut]);
            $soum_id = $pdo->lastInsertId();

            // Record file in strict 'fichiers' table
            $stmt = $pdo->prepare("INSERT INTO fichiers (soumission_id, nom_original, nom_stockage, type_mime, taille, chemin) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$soum_id, $_FILES['student_file']['name'], $file_name, $_FILES['student_file']['type'], $_FILES['student_file']['size'], $file_name]);
            $pdo->commit();
            header("Location: view_assignment.php?id=$devoir_id"); exit();
        }
    }
}

// 3. HANDLE GRADING (Strict Version)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['grade_submit']) && $role == 'professeur') {
    $soum_id = $_POST['soumission_id'];
    $note = $_POST['note'];
    $comment = $_POST['commentaire']; // This goes to 'feedback'
    
    // UPDATE using strict 'feedback' column name
    $stmt = $pdo->prepare("UPDATE soumissions SET note = ?, feedback = ?, statut = 'rendu', date_correction = NOW(), corrige_par = ? WHERE id = ?");
    $stmt->execute([$note, $comment, $user_id, $soum_id]);
    header("Location: view_assignment.php?id=$devoir_id"); exit();
}

// 4. FETCH SUBMISSIONS FOR DISPLAY
if ($role == 'professeur') {
    $stmt = $pdo->prepare("
        SELECT s.*, u.nom, u.prenom, f.nom_stockage 
        FROM soumissions s
        JOIN utilisateurs u ON s.etudiant_id = u.id
        LEFT JOIN fichiers f ON s.id = f.soumission_id
        WHERE s.devoir_id = ?
        ORDER BY s.date_soumission DESC
    ");
    $stmt->execute([$devoir_id]);
    $submissions = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT s.*, f.nom_stockage 
        FROM soumissions s
        LEFT JOIN fichiers f ON s.id = f.soumission_id
        WHERE s.devoir_id = ? AND s.etudiant_id = ?
    ");
    $stmt->execute([$devoir_id, $user_id]);
    $my_work = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Devoir: <?php echo htmlspecialchars($devoir['titre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 20px; }
        .btn-submit { background: #1967d2; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        .feedback-area { background: #e8f0fe; padding: 15px; border-radius: 8px; border-left: 5px solid #1967d2; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" style="text-decoration:none; color:#5f6368;">⬅ Retour</a>

    <div class="card">
        <h1 style="color:#1967d2; margin-top:0;"><?php echo htmlspecialchars($devoir['titre']); ?></h1>
        <p><strong>Instructions :</strong><br><?php echo nl2br(htmlspecialchars($devoir['instructions'])); ?></p>
        <p style="color:#5f6368;">📅 Date limite : <?php echo date('d/m/Y H:i', strtotime($devoir['date_limite'])); ?></p>
    </div>

    <?php if ($role == 'etudiant'): ?>
        <div class="card">
            <h3>Votre travail</h3>
            <?php if ($my_work): ?>
                <div style="margin-bottom:15px;">
                    Statut : <strong><?php echo ucfirst($my_work['statut']); ?></strong> 
                    (le <?php echo date('d/m à H:i', strtotime($my_work['date_soumission'])); ?>)
                </div>
                <?php if ($my_work['note'] !== null): ?>
                    <div class="feedback-area">
                        <h4 style="margin-top:0;">Note : <?php echo $my_work['note']; ?> / 20</h4>
                        <p style="margin:0;">💬 Feedback : "<?php echo htmlspecialchars($my_work['feedback'] ?? 'Aucun commentaire'); ?>"</p>
                    </div>
                <?php else: ?>
                    <p style="color:#fbbc04;">⏳ En attente de correction...</p>
                <?php endif; ?>
            <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <input type="file" name="student_file" required><br><br>
                    <button type="submit" class="btn-submit">Remettre le devoir</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($role == 'professeur'): ?>
        <div class="card">
            <h3>Copies rendues</h3>
            <table>
                <thead>
                    <tr><th>Étudiant</th><th>Fichier</th><th>Note / Feedback</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($sub['prenom'].' '.$sub['nom']); ?></td>
                            <td><a href="uploads/<?php echo $sub['nom_stockage']; ?>" download>📂 Voir</a></td>
                            <td>
                                <form method="POST" style="display:flex; gap:10px;">
                                    <input type="hidden" name="soumission_id" value="<?php echo $sub['id']; ?>">
                                    <input type="number" name="note" step="0.5" max="20" style="width:50px;" value="<?php echo $sub['note']; ?>">
                                    <input type="text" name="commentaire" placeholder="Feedback..." value="<?php echo htmlspecialchars($sub['feedback'] ?? ''); ?>">
                                    <button type="submit" name="grade_submit" class="btn-submit">💾</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

</body>
</html>