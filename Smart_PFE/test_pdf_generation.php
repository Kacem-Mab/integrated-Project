<?php

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Knp\Snappy\Pdf;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

echo "=== PDF Generation Test with KnpSnappy ===\n\n";

// Get the wkhtmltopdf path from environment
$wkhtmltopdfPath = $_ENV['WKHTMLTOPDF_PATH'] ?? 'not set';
echo "WKHTMLTOPDF_PATH: $wkhtmltopdfPath\n\n";

// For Windows paths with spaces, wrap in quotes
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && strpos($wkhtmltopdfPath, ' ') !== false) {
    $wkhtmltopdfPath = '"' . $wkhtmltopdfPath . '"';
    echo "Quoted path for Windows: $wkhtmltopdfPath\n\n";
}

// Create Knp\Snappy\Pdf instance
$pdf = new Pdf($wkhtmltopdfPath);

// Set options
$pdf->setOptions([
    'page-size' => 'A4',
    'orientation' => 'portrait',
    'margin-top' => 10,
    'margin-right' => 10,
    'margin-bottom' => 10,
    'margin-left' => 10,
    'encoding' => 'UTF-8',
]);

// Simple HTML content
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Test PDF</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h1 { color: #a12c2f; }
        .info { background: #f0f0f0; padding: 15px; border-radius: 8px; margin: 20px 0; }
    </style>
</head>
<body>
    <h1>KnpSnappy PDF Generation Test</h1>
    <div class="info">
        <p><strong>Date:</strong> ' . date('Y-m-d H:i:s') . '</p>
        <p><strong>Status:</strong> ✓ PDF generation is working!</p>
        <p><strong>Library:</strong> KnpSnappyBundle with wkhtmltopdf</p>
    </div>
    <h2>Sprint Report Example</h2>
    <p>This is a test to verify that PDF generation is working correctly with KnpSnappy.</p>
    <ul>
        <li>Sprint 1: Core Features</li>
        <li>Sprint 2: User Interface</li>
        <li>Sprint 3: Testing & Deployment</li>
    </ul>
</body>
</html>
';

try {
    echo "Generating PDF from HTML...\n";
    $pdfContent = $pdf->getOutputFromHtml($html);
    
    // Save to file
    $filename = 'test_sprint_report_' . date('Ymd_His') . '.pdf';
    file_put_contents($filename, $pdfContent);
    
    echo "✓ PDF generated successfully!\n";
    echo "  File saved: $filename\n";
    echo "  File size: " . number_format(strlen($pdfContent)) . " bytes\n\n";
    
    echo "=== Test Passed! ===\n";
    echo "KnpSnappy is working correctly and ready to use.\n";
    
} catch (Exception $e) {
    echo "✗ Error generating PDF:\n";
    echo "  " . $e->getMessage() . "\n";
    exit(1);
}
