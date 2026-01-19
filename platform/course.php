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

// 2. HANDLE NEW POST (Updated for Strict DB)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['new_post']) && $role == 'professeur') {
    $contenu = $_POST['contenu'];
    // Strict DB requires a TITLE for publications. We use a default one or add an input.
    $titre = "Annonce du " . date('d/m/Y'); 
    $date_publication = !empty($_POST['date_visible']) ? $_POST['date_visible'] : date('Y-m-d H:i:s');

    // Insert Publication
    $stmt = $pdo->prepare("INSERT INTO publications (cours_id, auteur_id, type, titre, contenu, date_publication, date_creation) VALUES (?, ?, 'annonce', ?, ?, ?, NOW())");
    $stmt->execute([$course_id, $user_id, $titre, $contenu, $date_publication]);
    $pub_id = $pdo->lastInsertId(); // Get ID for the file

    // Handle File Upload (Insert into 'fichiers' table)
    if (isset($_FILES['post_file']) && $_FILES['post_file']['error'] == 0) {
        $upload_dir = 'uploads/';
        $file_name = time() . "_" . basename($_FILES['post_file']['name']);
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['post_file']['tmp_name'], $target_path)) {
            $stmt_file = $pdo->prepare("INSERT INTO fichiers (publication_id, nom_original, nom_stockage, type_mime, taille, chemin) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_file->execute([$pub_id, $_FILES['post_file']['name'], $file_name, $_FILES['post_file']['type'], $_FILES['post_file']['size'], $file_name]);
        }
    }
    
    // Strict Notification
    $stmt_stu = $pdo->prepare("SELECT etudiant_id FROM inscriptions WHERE cours_id = ?");
    $stmt_stu->execute([$course_id]);
    $students = $stmt_stu->fetchAll();
    
    $stmt_n = $pdo->prepare("INSERT INTO notifications (utilisateur_id, type, titre, message, lien, cours_id, date_creation) VALUES (?, 'annonce', ?, ?, ?, ?, NOW())");
    foreach ($students as $s) {
        $stmt_n->execute([$s['etudiant_id'], 'Nouvelle Annonce', 'Le prof a publié une annonce.', "course.php?id=$course_id", $course_id]);
    }

    header("Location: course.php?id=$course_id"); exit();
}

// 3. FETCH POSTS (With Files joined)
$sql = "
    SELECT p.*, u.nom, u.prenom, f.nom_stockage as fichier 
    FROM publications p 
    JOIN utilisateurs u ON p.auteur_id = u.id 
    LEFT JOIN fichiers f ON f.publication_id = p.id
    WHERE p.cours_id = ? 
";
if ($role == 'etudiant') { $sql .= " AND p.date_publication <= NOW() "; }
$sql .= " ORDER BY p.date_publication DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$course_id]);
$posts = $stmt->fetchAll();

// ... (Rest of the HTML is mostly the same, just ensure $post['fichier'] uses 'nom_stockage')
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($course['titre']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js" referrerpolicy="origin"></script>
    <script>tinymce.init({ selector: '#rich-editor', height: 200, menubar: false, toolbar: 'undo redo | bold italic | alignleft aligncenter alignright | bullist numlist | link' });</script>
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; }
        .container { max-width: 800px; margin: 30px auto; padding: 0 20px; }
        .hero { background: <?php echo ($course['archive']) ? '#5f6368' : '#1967d2'; ?>; color: white; padding: 30px; border-radius: 8px 8px 0 0; }
        /* ... Add your previous CSS ... */
        .post-card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; border: 1px solid #ddd; }
        .nav-bar { background: white; padding: 0 20px; margin-bottom: 25px; display: flex; gap: 30px; }
        .nav-link { text-decoration: none; color: #5f6368; padding: 20px 0; }
        .nav-link.active { color: #1967d2; font-weight: bold; }
    </style>
</head>
<body>
<div class="container">
    <div class="hero">
        <h1><?php echo htmlspecialchars($course['titre']); ?></h1>
        <?php if ($role == 'professeur'): ?>
            <p>Code: <?php echo htmlspecialchars($course['code_invitation']); ?></p>
        <?php endif; ?>
    </div>
    
    <div class="nav-bar">
        <a href="#" class="nav-link active">Flux</a>
        <a href="classwork.php?id=<?php echo $course_id; ?>" class="nav-link">Travaux</a>
        <a href="members.php?id=<?php echo $course_id; ?>" class="nav-link">Personnes</a>
        <a href="resources.php?id=<?php echo $course_id; ?>" class="nav-link">Ressources</a>
        <a href="grades.php?id=<?php echo $course_id; ?>" class="nav-link">Notes</a>
        <a href="settings.php?id=<?php echo $course_id; ?>" class="nav-link">Paramètres</a>
    </div>

    <?php if ($role == 'professeur'): ?>
    <div style="background:white; padding:20px; border-radius:8px; margin-bottom:20px;">
        <form method="POST" enctype="multipart/form-data">
            <textarea id="rich-editor" name="contenu" placeholder="Message..."></textarea>
            <div style="margin-top:10px;">
                <input type="file" name="post_file">
                <input type="datetime-local" name="date_visible">
                <button type="submit" name="new_post">Publier</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <?php foreach ($posts as $post): ?>
        <div class="post-card">
            <h3><?php echo htmlspecialchars($post['prenom'] . ' ' . $post['nom']); ?></h3>
            <div><?php echo $post['contenu']; ?></div>
            <?php if (!empty($post['fichier'])): ?>
                <a href="uploads/<?php echo $post['fichier']; ?>" download>📎 Télécharger la pièce jointe</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>