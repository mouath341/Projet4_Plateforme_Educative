<?php
session_start();
require 'db.php';

// Security: Only Professors can export
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'professeur') {
    die("Accès refusé.");
}

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// 1. Fetch Students and Calculate Averages
$stmt = $pdo->prepare("
    SELECT u.nom, u.prenom, u.email, AVG(s.note) as moyenne
    FROM inscriptions i
    JOIN utilisateurs u ON i.etudiant_id = u.id
    LEFT JOIN soumissions s ON u.id = s.etudiant_id 
        AND s.devoir_id IN (SELECT id FROM devoirs WHERE cours_id = ?)
    WHERE i.cours_id = ?
    GROUP BY u.id
    ORDER BY u.nom ASC
");
$stmt->execute([$course_id, $course_id]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 2. Set Headers for CSV Download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=notes_cours_'.$course_id.'.csv');

// 3. Create File Output
$output = fopen('php://output', 'w');

// Add BOM for Excel (Fixes accents like é, à)
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Add Column Headers
fputcsv($output, ['Nom', 'Prénom', 'Email', 'Moyenne (/20)', 'Statut']);

// Add Data Rows
foreach ($students as $row) {
    $avg = ($row['moyenne'] !== null) ? round($row['moyenne'], 2) : 'N/A';
    $status = ($avg >= 10) ? 'Validé' : (($avg === 'N/A') ? '-' : 'Non validé');
    
    fputcsv($output, [
        $row['nom'], 
        $row['prenom'], 
        $row['email'], 
        str_replace('.', ',', $avg), // Excel prefers commas for decimals in some regions
        $status
    ]);
}

fclose($output);
exit();
?>