<?php

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\DBAL\DriverManager;

$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

$connectionParams = [
    'dbname' => 'symfony_db',
    'user' => 'root',
    'password' => '',
    'host' => '127.0.0.1',
    'driver' => 'pdo_mysql',
];

try {
    $conn = DriverManager::getConnection($connectionParams);
    
    echo "=== All Tables in symfony_db ===\n\n";
    
    $tables = $conn->fetchAllAssociative('SHOW TABLES');
    
    foreach ($tables as $table) {
        $tableName = array_values($table)[0];
        $count = $conn->fetchOne("SELECT COUNT(*) FROM `$tableName`");
        echo sprintf("%-30s %d rows\n", $tableName, $count);
    }
    
    echo "\nTotal tables: " . count($tables) . "\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
