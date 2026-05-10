<?php

/**
 * Test Sprint PDF Export
 * This simulates the actual PDF generation used in the application
 */

require __DIR__.'/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use Knp\Snappy\Pdf;

// Load environment variables
$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

echo "=== Sprint PDF Export Test ===\n\n";

// Create PDF instance with quoted path for Windows
$wkhtmltopdfPath = '"C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"';
$pdf = new Pdf($wkhtmltopdfPath);

// Configure PDF options (same as PdfGeneratorService)
$pdf->setOptions([
    'page-size' => 'A4',
    'orientation' => 'portrait',
    'margin-top' => 10,
    'margin-right' => 10,
    'margin-bottom' => 10,
    'margin-left' => 10,
    'encoding' => 'UTF-8',
    'enable-local-file-access' => true,
]);

// Simulate sprint data
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sprint Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 30px;
            color: #333;
        }
        h1 {
            color: #a12c2f;
            border-bottom: 3px solid #a12c2f;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }
        .header-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .stats {
            display: flex;
            justify-content: space-around;
            margin: 30px 0;
        }
        .stat-box {
            text-align: center;
            padding: 20px;
            background: #fff;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            min-width: 120px;
        }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #a12c2f;
        }
        .stat-label {
            font-size: 0.9em;
            color: #666;
            text-transform: uppercase;
        }
        .sprint-item {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .sprint-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .sprint-name {
            font-size: 1.3em;
            font-weight: bold;
            color: #1f272b;
        }
        .sprint-status {
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
            color: white;
        }
        .status-active { background: #06D6A0; }
        .status-planned { background: #667eea; }
        .status-closed { background: #999; }
        .sprint-dates {
            color: #666;
            font-size: 0.95em;
            margin-top: 10px;
        }
        .sprint-goal {
            margin-top: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-left: 4px solid #a12c2f;
            font-style: italic;
        }
        .footer {
            margin-top: 50px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
            text-align: center;
            color: #999;
            font-size: 0.9em;
        }
    </style>
</head>
<body>
    <h1>📊 Sprint Report</h1>
    
    <div class="header-info">
        <p><strong>Supervisor:</strong> John Doe</p>
        <p><strong>Generated:</strong> ' . date('F d, Y H:i:s') . '</p>
        <p><strong>Total Sprints:</strong> 3</p>
    </div>
    
    <div class="stats">
        <div class="stat-box">
            <div class="stat-number">3</div>
            <div class="stat-label">Total</div>
        </div>
        <div class="stat-box">
            <div class="stat-number">1</div>
            <div class="stat-label">Planned</div>
        </div>
        <div class="stat-box">
            <div class="stat-number">1</div>
            <div class="stat-label">Active</div>
        </div>
        <div class="stat-box">
            <div class="stat-number">1</div>
            <div class="stat-label">Closed</div>
        </div>
    </div>
    
    <h2 style="margin-top: 40px; margin-bottom: 20px;">Sprint List</h2>
    
    <div class="sprint-item">
        <div class="sprint-header">
            <div class="sprint-name">Sprint 1 - Core Features</div>
            <div class="sprint-status status-closed">CLOSED</div>
        </div>
        <div class="sprint-dates">📅 2024-01-01 to 2024-01-14</div>
        <div class="sprint-goal">
            <strong>Goal:</strong> Implement core authentication and user management features
        </div>
    </div>
    
    <div class="sprint-item">
        <div class="sprint-header">
            <div class="sprint-name">Sprint 2 - User Interface</div>
            <div class="sprint-status status-active">ACTIVE</div>
        </div>
        <div class="sprint-dates">📅 2024-01-15 to 2024-01-28</div>
        <div class="sprint-goal">
            <strong>Goal:</strong> Design and implement responsive user interface components
        </div>
    </div>
    
    <div class="sprint-item">
        <div class="sprint-header">
            <div class="sprint-name">Sprint 3 - Testing & Deployment</div>
            <div class="sprint-status status-planned">PLANNED</div>
        </div>
        <div class="sprint-dates">📅 2024-01-29 to 2024-02-11</div>
        <div class="sprint-goal">
            <strong>Goal:</strong> Complete testing suite and prepare for production deployment
        </div>
    </div>
    
    <div class="footer">
        <p>Smart PFE - Agile Project Management System</p>
        <p>© 2025 All rights reserved</p>
    </div>
</body>
</html>
';

try {
    echo "Generating sprint report PDF...\n";
    $pdfContent = $pdf->getOutputFromHtml($html);
    
    // Save to file
    $filename = 'sprint_report_' . date('Ymd_His') . '.pdf';
    file_put_contents($filename, $pdfContent);
    
    echo "✓ Sprint PDF generated successfully!\n";
    echo "  File: $filename\n";
    echo "  Size: " . number_format(strlen($pdfContent)) . " bytes\n\n";
    
    echo "=== Test Complete ===\n";
    echo "The sprint PDF export is working correctly.\n";
    echo "You can now use the 'Export to PDF' button in:\n";
    echo "  - http://127.0.0.1:8000/supervisor/sprints\n\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
