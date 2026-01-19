<?php
require 'db.php';

// 1. Show which database is currently connected
$stmt = $pdo->query("SELECT DATABASE()");
$current_db = $stmt->fetchColumn();
echo "<h1>🔌 You are connected to: <span style='color:red'>" . $current_db . "</span></h1>";

// 2. Show the columns inside the 'ressources' table
echo "<h3>Columns in 'ressources' table:</h3>";
try {
    $stmt = $pdo->query("DESCRIBE ressources");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>" . $col . "</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p style='color:red'>Table 'ressources' does not exist in this database!</p>";
}
?>