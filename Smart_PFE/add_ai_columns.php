<?php

echo "🔧 Ajout des colonnes IA dans la table 'meetings'\n\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=smart_pfe', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier si les colonnes existent déjà
    $stmt = $pdo->query('SHOW COLUMNS FROM meetings');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $columnsToAdd = [
        'raw_content' => "ALTER TABLE meetings ADD raw_content LONGTEXT DEFAULT NULL COMMENT 'Contenu brut du meeting (notes, discussion)'",
        'ai_summary' => "ALTER TABLE meetings ADD ai_summary LONGTEXT DEFAULT NULL COMMENT 'Résumé généré automatiquement par l''IA'",
        'ai_summary_generated_at' => "ALTER TABLE meetings ADD ai_summary_generated_at DATETIME DEFAULT NULL COMMENT 'Date de génération du résumé IA'"
    ];
    
    foreach ($columnsToAdd as $columnName => $sql) {
        if (!in_array($columnName, $columns)) {
            echo "➕ Ajout de la colonne '$columnName'...\n";
            $pdo->exec($sql);
            echo "   ✅ Colonne '$columnName' ajoutée avec succès\n";
        } else {
            echo "⏭️  Colonne '$columnName' existe déjà\n";
        }
    }
    
    echo "\n🎉 Toutes les colonnes IA sont maintenant présentes!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
