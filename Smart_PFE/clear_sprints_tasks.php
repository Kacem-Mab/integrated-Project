<?php

/**
 * Clear all data from sprints and tasks tables
 * WARNING: This will permanently delete all sprint and task data!
 */

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

// Get database connection details from environment
$dbUrl = $_ENV['DATABASE_URL'] ?? '';

// Parse DATABASE_URL
// Format: mysql://user:password@host:port/database
if (preg_match('/mysql:\/\/([^:]+):([^@]*)@([^:]+):(\d+)\/(.+)/', $dbUrl, $matches)) {
    $user = $matches[1];
    $password = $matches[2];
    $host = $matches[3];
    $port = $matches[4];
    $database = $matches[5];
    
    // Remove query parameters from database name
    $database = explode('?', $database)[0];
} else {
    echo "Error: Could not parse DATABASE_URL\n";
    exit(1);
}

echo "=== Clear Sprints and Tasks Data ===\n\n";
echo "Database: $database\n";
echo "Host: $host\n\n";

echo "WARNING: This will permanently delete ALL data from:\n";
echo "  - task table\n";
echo "  - sprint_progress table\n";
echo "  - sprint table\n\n";

// Confirmation
echo "Are you sure you want to continue? Type 'yes' to confirm: ";
$handle = fopen("php://stdin", "r");
$line = trim(fgets($handle));
fclose($handle);

if (strtolower($line) !== 'yes') {
    echo "\nOperation cancelled.\n";
    exit(0);
}

echo "\nConnecting to database...\n";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    echo "✓ Connected successfully\n\n";
    
    // Disable foreign key checks
    echo "Disabling foreign key checks...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Clear tasks table
    echo "Clearing tasks table...\n";
    $result = $pdo->exec("TRUNCATE TABLE tasks");
    echo "✓ Tasks cleared\n";
    
    // Clear sprint_progress table
    echo "Clearing sprint_progress table...\n";
    $result = $pdo->exec("TRUNCATE TABLE sprint_progress");
    echo "✓ Sprint progress cleared\n";
    
    // Clear sprints table
    echo "Clearing sprints table...\n";
    $result = $pdo->exec("TRUNCATE TABLE sprints");
    echo "✓ Sprints cleared\n";
    
    // Re-enable foreign key checks
    echo "\nRe-enabling foreign key checks...\n";
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    
    // Verify tables are empty
    echo "\nVerifying tables are empty:\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM tasks");
    $taskCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "  Tasks: $taskCount rows\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sprint_progress");
    $progressCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "  Sprint Progress: $progressCount rows\n";
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM sprints");
    $sprintCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "  Sprints: $sprintCount rows\n";
    
    echo "\n=== Operation Completed Successfully ===\n";
    echo "All sprint and task data has been cleared.\n";
    
} catch (PDOException $e) {
    echo "\n✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
