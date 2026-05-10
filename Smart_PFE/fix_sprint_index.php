<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=symfony_db', 'root', '');
try {
    $pdo->exec('ALTER TABLE sprints DROP INDEX idx_1d3c4e0bb03a8386');
    echo "✅ Ancien index supprimé\n";
} catch (Exception $e) {
    echo "⚠️  Ancien index déjà supprimé\n";
}

try {
    $pdo->exec('ALTER TABLE sprints ADD INDEX IDX_4EE46971B03A8386 (created_by_id)');
    echo "✅ Nouvel index créé\n";
} catch (Exception $e) {
    echo "⚠️  Nouvel index déjà existant\n";
}

echo "\n✅ Index synchronisé!\n";
