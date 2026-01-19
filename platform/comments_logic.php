<?php
// logic for posting a comment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_comment'])) {
    $contenu = trim($_POST['contenu_comm']);
    $pub_id = isset($_POST['pub_id']) ? (int)$_POST['pub_id'] : null;

    if (!empty($contenu)) {
        // STRICT DB: Insert into 'commentaires' table
        $stmt = $pdo->prepare("INSERT INTO commentaires (publication_id, auteur_id, contenu, date_creation) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$pub_id, $_SESSION['user_id'], $contenu]);
        
        // Refresh page to show comment
        header("Location: " . $_SERVER['PHP_SELF'] . "?id=" . $course_id);
        exit();
    }
}

// Function to fetch comments for a specific publication
function getComments($pdo, $pub_id) {
    $stmt = $pdo->prepare("
        SELECT c.*, u.nom, u.prenom 
        FROM commentaires c 
        JOIN utilisateurs u ON c.auteur_id = u.id 
        WHERE c.publication_id = ? 
        ORDER BY c.date_creation ASC
    ");
    $stmt->execute([$pub_id]);
    return $stmt->fetchAll();
}
?>