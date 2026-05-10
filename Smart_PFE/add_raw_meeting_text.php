<?php

echo "🔧 Ajout de la colonne raw_meeting_text dans meeting_reports\n\n";

try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=smart_pfe', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Vérifier si la colonne existe déjà
    $stmt = $pdo->query('SHOW COLUMNS FROM meeting_reports');
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('raw_meeting_text', $columns)) {
        echo "➕ Ajout de la colonne 'raw_meeting_text'...\n";
        $pdo->exec("ALTER TABLE meeting_reports ADD raw_meeting_text LONGTEXT DEFAULT NULL COMMENT 'Texte brut du meeting pour génération IA'");
        echo "   ✅ Colonne 'raw_meeting_text' ajoutée avec succès\n";
    } else {
        echo "⏭️  Colonne 'raw_meeting_text' existe déjà\n";
    }
    
    echo "\n🎉 Colonne ajoutée avec succès!\n";
    
} catch (Exception $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
}
