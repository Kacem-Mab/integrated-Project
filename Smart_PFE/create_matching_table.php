<?php
// Script pour créer la table matching_scores

$host = '127.0.0.1';
$db = 'symfony_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $sql = file_get_contents(__DIR__ . '/create_matching_scores_table.sql');
    
    $pdo->exec($sql);
    
    echo "✅ Table matching_scores créée avec succès!\n";
    
    // Vérifier la table
    $stmt = $pdo->query("DESCRIBE matching_scores");
    echo "\n📊 Structure de la table:\n";
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "  - {$row['Field']} ({$row['Type']})\n";
    }
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
