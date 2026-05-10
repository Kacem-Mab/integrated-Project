<?php

echo "🔍 Vérification des colonnes IA dans la table 'meetings'\n\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=smart_pfe', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $stmt = $pdo->query('SHOW COLUMNS FROM meetings');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $aiColumns = ['raw_content', 'ai_summary', 'ai_summary_generated_at'];
    $found = [];
    
    foreach ($columns as $column) {
        if (in_array($column['Field'], $aiColumns)) {
            $found[] = $column['Field'];
            echo "✅ " . $column['Field'] . " (" . $column['Type'] . ")\n";
        }
    }
    
    echo "\n";
    
    if (count($found) === 3) {
        echo "🎉 Toutes les colonnes IA sont présentes!\n";
    } else {
        echo "⚠️ Colonnes manquantes: " . implode(', ', array_diff($aiColumns, $found)) . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
