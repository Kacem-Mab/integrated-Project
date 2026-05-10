<?php

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

// Get the wkhtmltopdf path from environment
$wkhtmltopdfPath = $_ENV['WKHTMLTOPDF_PATH'] ?? 'not set';

echo "=== KnpSnappy Configuration Test ===\n\n";
echo "WKHTMLTOPDF_PATH: $wkhtmltopdfPath\n\n";

// Check if the binary exists
if (file_exists($wkhtmltopdfPath)) {
    echo "✓ Binary file exists at the specified path\n";
} else {
    echo "✗ Binary file NOT found at the specified path\n";
    echo "  Please verify the path is correct\n";
    exit(1);
}

// Check if the binary is executable (on Windows, this always returns true)
if (is_executable($wkhtmltopdfPath) || strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    echo "✓ Binary is executable\n";
} else {
    echo "✗ Binary is NOT executable\n";
    exit(1);
}

// Try to get version
echo "\nTrying to execute wkhtmltopdf --version...\n";
$command = '"' . $wkhtmltopdfPath . '" --version';
exec($command, $output, $returnCode);

if ($returnCode === 0) {
    echo "✓ Successfully executed wkhtmltopdf\n";
    echo "  Version: " . implode("\n  ", $output) . "\n";
} else {
    echo "✗ Failed to execute wkhtmltopdf\n";
    echo "  Return code: $returnCode\n";
    exit(1);
}

echo "\n=== All checks passed! ===\n";
echo "KnpSnappyBundle is properly configured.\n";
