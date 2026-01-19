<?php
// --- DEBUG MODE: ON ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// ----------------------

session_start();
require 'db.php';

// Check Login
if (!isset($_SESSION['user_id'])) { 
    echo "Redirection vers login..."; 
    header("Location: index.php"); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];
$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Security Check: Does the course exist?
$stmt = $pdo->prepare("SELECT * FROM cours WHERE id = ?");
$stmt->execute([$course_id]);
$course = $stmt->fetch();

if (!$course) {
    die("<h1 style='color:red; text-align:center; margin-top:50px;'>Erreur: Cours introuvable (ID: $course_id)</h1><p style='text-align:center;'>Vérifiez que vous avez bien créé un cours.</p>");
}

// 1. FETCH ALL ASSIGNMENTS
$stmt = $pdo->prepare("SELECT id, titre, points_max FROM devoirs WHERE cours_id = ? ORDER BY date_creation DESC");
$stmt->execute([$course_id]);
$devoirs = $stmt->fetchAll();

// 2. CSV EXPORT LOGIC (Prof Only)
if (isset($_POST['export_csv']) && $role == 'professeur') {
    // Clear buffer to prevent whitespace issues
    if (ob_get_level()) ob_end_clean();
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="notes_cours_'.$course_id.'.csv"');
    $output = fopen('php://output', 'w');
    
    // Header Row
    $header = ['Nom', 'Prénom'];
    foreach ($devoirs as $d) { $header[] = $d['titre'] . " (/" . $d['points_max'] . ")"; }
    $header[] = 'Moyenne';
    fputcsv($output, $header);

    // Get Students
    $stmt_s = $pdo->prepare("
        SELECT u.id, u.nom, u.prenom 
        FROM inscriptions i 
        JOIN utilisateurs u ON i.etudiant_id = u.id 
        WHERE i.cours_id = ? 
        ORDER BY u.nom ASC
    ");
    $stmt_s->execute([$course_id]);
    $students = $stmt_s->fetchAll();

    foreach ($students as $stu) {
        $row = [$stu['nom'], $stu['prenom']];
        $total_score = 0;
        $total_max = 0;
        
        foreach ($devoirs as $d) {
            $stmt_g = $pdo->prepare("SELECT note FROM soumissions WHERE devoir_id = ? AND etudiant_id = ?");
            $stmt_g->execute([$d['id'], $stu['id']]);
            $grade = $stmt_g->fetch();
            
            if ($grade && $grade['note'] !== null) {
                $row[] = $grade['note'];
                $total_score += $grade['note'];
                $total_max += $d['points_max'];
            } else {
                $row[] = "-";
            }
        }
        
        // Calculate Average
        $avg = ($total_max > 0) ? round(($total_score / $total_max) * 20, 2) : 0;
        $row[] = $avg . "/20";
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Notes - <?php echo htmlspecialchars($course['titre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 1200px; margin: 30px auto; padding: 0 20px; }
        .back-link { display: inline-block; margin-bottom: 20px; text-decoration: none; color: #5f6368; font-weight: 500; }
        
        .header-box { background: white; padding: 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .btn-export { background: #137333; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-weight: bold; }
        
        .grades-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 2px rgba(0,0,0,0.1); }
        .grades-table th, .grades-table td { padding: 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .grades-table th { background: #f8f9fa; font-weight: bold; color: #3c4043; border-right: 1px solid #ddd; }
        .grades-table td { border-right: 1px solid #eee; }
        .grade-cell { font-weight: bold; color: #3c4043; }
        .no-grade { color: #9aa0a6; font-style: italic; }
        
        /* Nav Bar from previous pages */
        .nav-bar { background: white; padding: 0 20px; border-radius: 8px; box-shadow: 0 1px 2px rgba(0,0,0,0.1); margin-bottom: 25px; display: flex; gap: 30px; }
        .nav-link { text-decoration: none; color: #5f6368; font-weight: 500; padding: 20px 0; border-bottom: 3px solid transparent; }
        .nav-link:hover { color: #1967d2; background: #f5f8fd; }
        .nav-link.active { color: #1967d2; border-bottom-color: #1967d2; font-weight: bold; }
    </style>
</head>
<body>

<div class="container">
    <a href="dashboard.php" class="back-link">⬅ Retour au Tableau de bord</a>
    
    <div class="nav-bar">
        <a href="course.php?id=<?php echo $course_id; ?>" class="nav-link">Flux</a>
        <a href="classwork.php?id=<?php echo $course_id; ?>" class="nav-link">Travaux</a>
        <a href="members.php?id=<?php echo $course_id; ?>" class="nav-link">Personnes</a>
        <a href="resources.php?id=<?php echo $course_id; ?>" class="nav-link">Ressources</a>
        <a href="#" class="nav-link active">Notes</a>
        <?php if ($role == 'professeur'): ?>
            <a href="settings.php?id=<?php echo $course_id; ?>" class="nav-link">Paramètres</a>
        <?php endif; ?>
    </div>

    <div class="header-box">
        <h1 style="margin:0;">Carnet de notes</h1>
        <?php if ($role == 'professeur'): ?>
            <form method="POST">
                <button type="submit" name="export_csv" class="btn-export">📊 Exporter en CSV</button>
            </form>
        <?php endif; ?>
    </div>

    <div style="overflow-x: auto;">
        <table class="grades-table">
            <thead>
                <tr>
                    <?php if ($role == 'professeur'): ?>
                        <th style="min-width:150px;">Étudiant</th>
                    <?php else: ?>
                        <th>Devoir</th>
                    <?php endif; ?>

                    <?php if ($role == 'professeur'): ?>
                        <?php foreach ($devoirs as $d): ?>
                            <th><?php echo htmlspecialchars($d['titre']); ?> <br><small style="font-weight:normal;">(/<?php echo $d['points_max']; ?>)</small></th>
                        <?php endforeach; ?>
                        <th>Moyenne</th>
                    <?php else: ?>
                        <th>Note</th>
                        <th>Feedback</th>
                        <th>Statut</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($role == 'professeur'): ?>
                    <?php
                    // PROFESSOR VIEW
                    $stmt_s = $pdo->prepare("SELECT u.id, u.nom, u.prenom FROM inscriptions i JOIN utilisateurs u ON i.etudiant_id = u.id WHERE i.cours_id = ? ORDER BY u.nom ASC");
                    $stmt_s->execute([$course_id]);
                    $students = $stmt_s->fetchAll();
                    ?>
                    <?php foreach ($students as $stu): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($stu['nom'] . ' ' . $stu['prenom']); ?></td>
                            <?php 
                            $total = 0; 
                            $max = 0;
                            foreach ($devoirs as $d): 
                                $stmt_g = $pdo->prepare("SELECT note FROM soumissions WHERE devoir_id = ? AND etudiant_id = ?");
                                $stmt_g->execute([$d['id'], $stu['id']]);
                                $grade = $stmt_g->fetch();
                            ?>
                                <td>
                                    <?php 
                                    if ($grade && $grade['note'] !== null) {
                                        echo "<span class='grade-cell'>" . $grade['note'] . "</span>";
                                        $total += $grade['note'];
                                        $max += $d['points_max'];
                                    } else {
                                        echo "<span class='no-grade'>-</span>";
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                            <td>
                                <strong>
                                <?php echo ($max > 0) ? round(($total/$max)*20, 2) . "/20" : "-"; ?>
                                </strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    
                    <?php 
                    // STUDENT VIEW
                    foreach ($devoirs as $d): 
                        $stmt_g = $pdo->prepare("SELECT note, feedback, statut FROM soumissions WHERE devoir_id = ? AND etudiant_id = ?");
                        $stmt_g->execute([$d['id'], $user_id]);
                        $my_work = $stmt_g->fetch();
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($d['titre']); ?></strong>
                                <br><small>Sur <?php echo $d['points_max']; ?> points</small>
                            </td>
                            <td>
                                <?php 
                                if ($my_work && $my_work['note'] !== null) {
                                    echo "<span class='grade-cell'>" . $my_work['note'] . "</span>";
                                } else {
                                    echo "<span class='no-grade'>Pas encore noté</span>";
                                }
                                ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($my_work['feedback'] ?? '-'); ?>
                            </td>
                            <td>
                                <?php 
                                    $status = $my_work['statut'] ?? 'Non rendu';
                                    $color = ($status == 'rendu' || $status == 'soumis') ? 'green' : (($status == 'en_retard') ? 'red' : 'grey');
                                    echo "<span style='color:$color; font-weight:bold;'>" . ucfirst($status) . "</span>";
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>