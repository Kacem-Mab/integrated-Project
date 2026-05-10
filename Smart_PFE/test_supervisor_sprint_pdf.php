<?php

require_once __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

echo "=== Testing Supervisor Sprint PDF Export with KnpSnappy ===\n\n";

// Test 1: Check if wkhtmltopdf is accessible
echo "1. Checking wkhtmltopdf binary...\n";
$wkhtmltopdfPath = $_ENV['WKHTMLTOPDF_PATH'] ?? 'C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe';
echo "   Path: $wkhtmltopdfPath\n";

if (file_exists($wkhtmltopdfPath)) {
    echo "   ✓ Binary found!\n";
    
    // Test version
    exec("\"$wkhtmltopdfPath\" --version", $output, $returnCode);
    if ($returnCode === 0) {
        echo "   ✓ Version: " . implode(' ', $output) . "\n";
    }
} else {
    echo "   ✗ Binary not found at specified path!\n";
}

echo "\n2. Testing KnpSnappy PDF generation...\n";

try {
    // Create a simple HTML for testing
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Test Supervisor Sprint PDF</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            h1 { color: #a12c2f; }
            .sprint { background: #f8f9fa; padding: 15px; margin: 10px 0; border-radius: 8px; }
        </style>
    </head>
    <body>
        <h1>Supervisor Sprints Report</h1>
        <p>Generated on: ' . date('Y-m-d H:i:s') . '</p>
        
        <div class="sprint">
            <h3>Sprint 1 - Test Sprint</h3>
            <p><strong>Status:</strong> Active</p>
            <p><strong>Assigned To:</strong> John Doe</p>
            <p><strong>Goal:</strong> Complete the authentication module</p>
        </div>
        
        <div class="sprint">
            <h3>Sprint 2 - Team Sprint</h3>
            <p><strong>Status:</strong> Planned</p>
            <p><strong>Assigned To:</strong> Entire Team</p>
            <p><strong>Goal:</strong> Implement dashboard features</p>
        </div>
    </body>
    </html>
    ';
    
    // Initialize KnpSnappy with properly quoted path for Windows
    $quotedPath = '"' . $wkhtmltopdfPath . '"';
    $snappy = new \Knp\Snappy\Pdf($quotedPath);
    
    // Configure options
    $options = [
        'page-size' => 'A4',
        'orientation' => 'Portrait',
        'margin-top' => '10mm',
        'margin-right' => '10mm',
        'margin-bottom' => '10mm',
        'margin-left' => '10mm',
        'encoding' => 'UTF-8',
        'enable-local-file-access' => true,
    ];
    
    // Generate PDF
    $pdfContent = $snappy->getOutputFromHtml($html, $options);
    
    // Save to file
    $filename = 'test_supervisor_sprint_' . date('Ymd_His') . '.pdf';
    file_put_contents($filename, $pdfContent);
    
    echo "   ✓ PDF generated successfully!\n";
    echo "   ✓ File saved as: $filename\n";
    echo "   ✓ File size: " . number_format(strlen($pdfContent)) . " bytes\n";
    
} catch (Exception $e) {
    echo "   ✗ Error: " . $e->getMessage() . "\n";
}

echo "\n3. Summary:\n";
echo "   - PdfGeneratorService now uses KnpSnappy instead of Dompdf\n";
echo "   - All PDF exports (projects, comments, sprints) use wkhtmltopdf\n";
echo "   - Better rendering quality and CSS support\n";
echo "   - Supervisor sprint PDF export: /supervisor/sprints/export/pdf\n";
echo "   - Student sprint PDF export: /student/sprints/export/pdf\n";

echo "\n=== Test Complete ===\n";
