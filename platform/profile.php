<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit(); }
$user_id = $_SESSION['user_id'];
$message = "";
$error = "";

// 1. HANDLE FORM SUBMISSION
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    
    // Avatar Upload
    $avatar_path = null;
    if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $upload_dir = 'uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir);
        $file_name = "avatar_" . $user_id . "_" . time() . ".jpg"; // Force unique name
        $target_path = $upload_dir . $file_name;
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target_path)) {
            $avatar_path = $file_name;
        }
    }

    // Password Update
    $password_sql = "";
    $params = [$nom, $prenom, $email];
    
    if (!empty($_POST['password'])) {
        $password_sql = ", mot_de_passe = ?"; // Note: Use password_hash() in production
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    if ($avatar_path) {
        $password_sql .= ", avatar_path = ?";
        $params[] = $avatar_path;
    }

    $params[] = $user_id; // For WHERE clause

    // Update Database
    $sql = "UPDATE utilisateurs SET nom = ?, prenom = ?, email = ? $password_sql WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute($params)) {
        $_SESSION['nom'] = $nom; // Update session immediately
        $message = "Profil mis à jour avec succès !";
    } else {
        $error = "Erreur lors de la mise à jour.";
    }
}

// 2. FETCH CURRENT INFO
$stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; background: #f0f2f5; margin: 0; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        
        .profile-card { background: white; width: 100%; max-width: 500px; padding: 40px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { margin: 10px 0 5px; color: #202124; }
        .header p { color: #5f6368; margin: 0; }

        /* Avatar Circle */
        .avatar-container { position: relative; width: 100px; height: 100px; margin: 0 auto 20px; }
        .avatar-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; border: 2px solid #e0e0e0; }
        .avatar-upload { position: absolute; bottom: 0; right: 0; background: #1967d2; color: white; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; font-size: 1.2rem; border: 2px solid white; }
        .avatar-input { display: none; }

        /* Form Styles */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; color: #5f6368; font-weight: 500; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 10px; border: 1px solid #dadce0; border-radius: 4px; box-sizing: border-box; font-size: 1rem; transition: border 0.2s; }
        .form-control:focus { border-color: #1967d2; outline: none; }

        .btn-save { background: #1967d2; color: white; border: none; width: 100%; padding: 12px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 1rem; margin-top: 10px; }
        .btn-save:hover { background: #1557b0; }

        .back-link { display: block; text-align: center; margin-top: 20px; text-decoration: none; color: #5f6368; }
        .back-link:hover { color: #202124; }

        .alert { padding: 10px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .alert-success { background: #e6f4ea; color: #137333; }
        .alert-error { background: #fce8e6; color: #c5221f; }
    </style>
</head>
<body>

<div class="profile-card">
    <div class="header">
        <form method="POST" enctype="multipart/form-data">
            
            <div class="avatar-container">
                <?php 
                    $img = !empty($user['avatar_path']) ? 'uploads/'.$user['avatar_path'] : 'https://via.placeholder.com/100'; 
                ?>
                <img src="<?php echo $img; ?>" class="avatar-img" id="preview">
                <label for="file-upload" class="avatar-upload">📷</label>
                <input id="file-upload" name="avatar" type="file" class="avatar-input" accept="image/*" onchange="previewImage(event)">
            </div>

            <h1><?php echo htmlspecialchars($user['prenom'] . ' ' . $user['nom']); ?></h1>
            <p>Gérez vos informations personnelles</p>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

    <div class="form-group">
        <label>Prénom</label>
        <input type="text" name="prenom" class="form-control" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
    </div>

    <div class="form-group">
        <label>Nom</label>
        <input type="text" name="nom" class="form-control" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
    </div>

    <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
    </div>

    <div class="form-group">
        <label>Nouveau mot de passe (laisser vide pour ne pas changer)</label>
        <input type="password" name="password" class="form-control" placeholder="••••••••">
    </div>

    <button type="submit" class="btn-save">Enregistrer les modifications</button>
    </form>

    <a href="dashboard.php" class="back-link">⬅ Retour au tableau de bord</a>
</div>

<script>
    // Simple JS to preview the image instantly before saving
    function previewImage(event) {
        var reader = new FileReader();
        reader.onload = function(){
            var output = document.getElementById('preview');
            output.src = reader.result;
        };
        reader.readAsDataURL(event.target.files[0]);
    }
</script>

</body>
</html>