<?php
/**
 * Synchronisation finale du schéma Doctrine
 */

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

$databaseUrl = $_ENV['DATABASE_URL'];
preg_match('/mysql:\/\/([^:]+):([^@]*)@([^:]+):(\d+)\/(.+)\?/', $databaseUrl, $matches);

$user = $matches[1];
$password = $matches[2];
$host = $matches[3];
$port = $matches[4];
$database = explode('?', $matches[5])[0];

echo "🔧 Synchronisation du schéma Doctrine\n\n";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
        $user,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    
    $commands = [
        "ALTER TABLE audit_logs CHANGE details details JSON DEFAULT NULL, CHANGE ip_address ip_address VARCHAR(45) DEFAULT NULL",
        "ALTER TABLE candidatures CHANGE cv_path cv_path VARCHAR(255) DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE portfolio_url portfolio_url VARCHAR(255) DEFAULT NULL, CHANGE interview_date interview_date DATE DEFAULT NULL",
        "ALTER TABLE chat_messages CHANGE context context VARCHAR(100) DEFAULT NULL",
        "ALTER TABLE comments CHANGE commentable_type commentable_type VARCHAR(50) DEFAULT NULL, CHANGE subject subject VARCHAR(150) DEFAULT NULL, CHANGE comment_type comment_type VARCHAR(50) DEFAULT NULL, CHANGE target target VARCHAR(50) DEFAULT NULL, CHANGE importance importance VARCHAR(50) DEFAULT NULL, CHANGE reference reference VARCHAR(255) DEFAULT NULL, CHANGE sentiment sentiment VARCHAR(20) DEFAULT NULL",
        "ALTER TABLE documents CHANGE file_type file_type VARCHAR(50) DEFAULT NULL, CHANGE category category VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE establishments CHANGE phone phone VARCHAR(20) DEFAULT NULL, CHANGE logo logo VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE login_history CHANGE email_attempted email_attempted VARCHAR(255) DEFAULT NULL",
        "ALTER TABLE matching_scores CHANGE skills_score skills_score NUMERIC(5, 2) DEFAULT NULL, CHANGE description_score description_score NUMERIC(5, 2) DEFAULT NULL, CHANGE keywords_score keywords_score NUMERIC(5, 2) DEFAULT NULL, CHANGE matched_skills matched_skills JSON DEFAULT NULL, CHANGE missing_skills missing_skills JSON DEFAULT NULL",
        "ALTER TABLE meetings CHANGE meeting_type meeting_type VARCHAR(50) DEFAULT NULL, CHANGE location location VARCHAR(255) DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE meeting_link meeting_link VARCHAR(500) DEFAULT NULL, CHANGE ai_summary_generated_at ai_summary_generated_at DATETIME DEFAULT NULL",
        "ALTER TABLE meeting_reports CHANGE status status VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE projects CHANGE project_type project_type VARCHAR(255) DEFAULT NULL, CHANGE join_code join_code VARCHAR(10) DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE project_members CHANGE status status VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE project_offers CHANGE deadline deadline DATE DEFAULT NULL, CHANGE status status VARCHAR(50) DEFAULT NULL",
        "ALTER TABLE sprints CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE start_date start_date DATE DEFAULT NULL, CHANGE end_date end_date DATE DEFAULT NULL, CHANGE ai_recommendations ai_recommendations JSON DEFAULT NULL",
        "ALTER TABLE supervision_requests CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE responded_at responded_at DATETIME DEFAULT NULL",
        "ALTER TABLE tasks CHANGE status status VARCHAR(50) DEFAULT NULL, CHANGE priority priority VARCHAR(50) DEFAULT NULL, CHANGE deadline deadline DATE DEFAULT NULL",
        "ALTER TABLE users CHANGE phone phone VARCHAR(20) DEFAULT NULL, CHANGE profile_picture profile_picture VARCHAR(255) DEFAULT NULL, CHANGE skills skills JSON DEFAULT NULL, CHANGE experiences experiences JSON DEFAULT NULL, CHANGE formations formations JSON DEFAULT NULL, CHANGE email_verified_at email_verified_at DATETIME DEFAULT NULL, CHANGE verification_token verification_token VARCHAR(255) DEFAULT NULL, CHANGE password_reset_token password_reset_token VARCHAR(255) DEFAULT NULL, CHANGE password_reset_expires password_reset_expires DATETIME DEFAULT NULL, CHANGE locked_until locked_until DATETIME DEFAULT NULL, CHANGE last_login_at last_login_at DATETIME DEFAULT NULL, CHANGE last_login_ip last_login_ip VARCHAR(45) DEFAULT NULL, CHANGE two_factor_secret two_factor_secret VARCHAR(255) DEFAULT NULL, CHANGE remember_token remember_token VARCHAR(100) DEFAULT NULL, CHANGE competences competences JSON DEFAULT NULL",
        "ALTER TABLE messenger_messages CHANGE delivered_at delivered_at DATETIME DEFAULT NULL COMMENT '(DC2Type:datetime_immutable)'",
    ];
    
    $success = 0;
    $skipped = 0;
    
    foreach ($commands as $index => $sql) {
        $num = $index + 1;
        try {
            $pdo->exec($sql);
            echo "✅ [$num/" . count($commands) . "] Appliqué\n";
            $success++;
        } catch (PDOException $e) {
            echo "⚠️  [$num/" . count($commands) . "] Ignoré (déjà appliqué)\n";
            $skipped++;
        }
    }
    
    echo "\n" . str_repeat("=", 50) . "\n";
    echo "✅ Succès: $success\n";
    echo "⚠️  Ignorés: $skipped\n";
    echo str_repeat("=", 50) . "\n\n";
    
    echo "🎉 Synchronisation terminée!\n";
    echo "Exécutez: php bin/console doctrine:schema:validate\n";
    
} catch (PDOException $e) {
    echo "❌ Erreur: " . $e->getMessage() . "\n";
    exit(1);
}
