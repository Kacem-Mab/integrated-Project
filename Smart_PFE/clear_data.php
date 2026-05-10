<?php

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Doctrine\DBAL\DriverManager;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

// Parse DATABASE_URL
$databaseUrl = $_ENV['DATABASE_URL'];
preg_match('/mysql:\/\/([^:]+):([^@]*)@([^:]+):(\d+)\/(.+)\?/', $databaseUrl, $matches);

$connectionParams = [
    'dbname' => 'symfony_db',
    'user' => 'root',
    'password' => '',
    'host' => '127.0.0.1',
    'driver' => 'pdo_mysql',
];

try {
    $conn = DriverManager::getConnection($connectionParams);
    
    echo "Connected to database successfully!\n\n";
    
    // Disable foreign key checks
    $conn->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
    echo "Foreign key checks disabled\n";
    
    // Get all tables
    $tables = $conn->fetchAllAssociative('SHOW TABLES');
    echo "Found " . count($tables) . " tables\n\n";
    
    // Tables to clear (using actual table names from database)
    $tablesToClear = ['tasks', 'sprints', 'sprint_progress', 'users', 'login_history', 
                      'audit_logs', 'project_members', 'candidatures', 'meetings', 
                      'meeting_reports', 'comments', 'documents', 'supervision_requests',
                      'meeting_participants'];
    
    foreach ($tablesToClear as $table) {
        try {
            $result = $conn->executeStatement("TRUNCATE TABLE `$table`");
            echo "✓ Cleared table: $table\n";
        } catch (\Exception $e) {
            echo "✗ Could not clear table $table: " . $e->getMessage() . "\n";
        }
    }
    
    // Re-enable foreign key checks
    $conn->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
    echo "\nForeign key checks re-enabled\n";
    
    // Verify counts
    echo "\n=== Verification ===\n";
    foreach ($tablesToClear as $table) {
        try {
            $count = $conn->fetchOne("SELECT COUNT(*) FROM `$table`");
            echo "$table: $count rows\n";
        } catch (\Exception $e) {
            echo "$table: Table doesn't exist\n";
        }
    }
    
    echo "\n✓ Done!\n";
    
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    exit(1);
}
