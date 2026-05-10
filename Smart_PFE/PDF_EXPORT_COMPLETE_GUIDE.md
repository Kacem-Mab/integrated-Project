# PDF Export System - Complete Guide

## 📋 Overview

The PDF export system allows supervisors and students to export sprint reports as professional PDF documents using **KnpSnappyBundle** with **wkhtmltopdf**.

---

## 🏗️ Architecture

```
User clicks "Export PDF" button
    ↓
Controller receives request
    ↓
Fetches sprints + calculates statistics
    ↓
Calls PdfGeneratorService
    ↓
Twig renders HTML template
    ↓
KnpSnappy converts HTML → PDF (using wkhtmltopdf)
    ↓
Returns PDF file to browser
```

---

## 🔧 Components

### 1. Service Layer

**File:** `src/Service/PdfGeneratorService.php`

```php
class PdfGeneratorService
{
    public function __construct(
        private Environment $twig,
        private Pdf $knpSnappyPdf
    ) {}

    public function generateSprintListPdf(
        array $sprints, 
        array $stats = [], 
        ?string $supervisorName = null
    ): string {
        // Step 1: Render HTML from Twig template
        $html = $this->twig->render('pdf/sprint_list.html.twig', [
            'sprints' => $sprints,
            'stats' => $stats,
            'supervisorName' => $supervisorName,
        ]);
        
        // Step 2: Convert HTML to PDF using wkhtmltopdf
        return $this->knpSnappyPdf->getOutputFromHtml($html, [
            'page-size' => 'A4',
            'orientation' => 'Portrait',
            'margin-top' => '10mm',
            'margin-right' => '10mm',
            'margin-bottom' => '10mm',
            'margin-left' => '10mm',
            'encoding' => 'UTF-8',
            'enable-local-file-access' => true,
        ]);
    }
}
```

**What it does:**
1. Takes sprint data as input
2. Renders HTML using Twig template
3. Converts HTML to PDF binary using wkhtmltopdf
4. Returns PDF content as string

---

### 2. Controller Layer

**File:** `src/Controller/SupervisorSprintController.php`

```php
#[Route('/export/pdf', name: 'supervisor_sprint_export_pdf', methods: ['GET'])]
public function exportPdf(): Response
{
    $supervisor = $this->getUser();
    
    // Step 1: Get all supervised projects
    $projects = $this->projectRepository->findBy(['supervisor' => $supervisor]);
    
    // Step 2: Collect all sprints from these projects
    $allSprints = [];
    foreach ($projects as $project) {
        $sprints = $this->sprintRepository->findBy(
            ['project' => $project],
            ['sprintNumber' => 'DESC']
        );
        foreach ($sprints as $sprint) {
            $allSprints[] = $sprint;
        }
    }
    
    // Step 3: Calculate statistics
    $stats = [
        'total' => count($allSprints),
        'planned' => count(array_filter($allSprints, fn($s) => $s->getStatus()->value === 'planned')),
        'active' => count(array_filter($allSprints, fn($s) => $s->getStatus()->value === 'active')),
        'closed' => count(array_filter($allSprints, fn($s) => $s->getStatus()->value === 'closed')),
    ];
    
    // Step 4: Generate PDF
    $pdfContent = $this->pdfGenerator->generateSprintListPdf(
        $allSprints,
        $stats,
        $supervisor->getName()
    );
    
    // Step 5: Return as downloadable PDF
    return new Response(
        $pdfContent,
        Response::HTTP_OK,
        [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="sprints_report_' . date('Y-m-d') . '.pdf"',
        ]
    );
}
```

**What it does:**
1. Gets current user (supervisor)
2. Fetches all sprints from supervised projects
3. Calculates statistics (total, planned, active, closed)
4. Calls PDF generator service
5. Returns PDF as HTTP response with download headers

---

### 3. Template Layer

**File:** `templates/pdf/sprint_list.html.twig`

```html
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Sprints Report</title>
    <style>
        /* Inline CSS for PDF styling */
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            color: #333;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #a12c2f;
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-weight: bold;
        }
        
        .status-planned { background: #667eea; color: white; }
        .status-active { background: #06D6A0; color: white; }
        .status-closed { background: #999; color: white; }
    </style>
</head>
<body>
    <!-- Header with title and date -->
    <div class="header">
        <h1>Sprints Report</h1>
        <div>Supervisor: {{ supervisorName }}</div>
        <div>Generated on {{ "now"|date("F d, Y \\a\\t H:i") }}</div>
    </div>

    <!-- Statistics boxes -->
    <div class="stats-grid">
        <div class="stat-box">
            <div class="number">{{ stats.total }}</div>
            <div class="label">Total Sprints</div>
        </div>
        <!-- More stat boxes... -->
    </div>

    <!-- Sprints table -->
    <table class="sprint-table">
        <thead>
            <tr>
                <th>#</th>
                <th>Sprint Name</th>
                <th>Project</th>
                <th>Assigned To</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Tasks</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            {% for sprint in sprints %}
            <tr>
                <td>{{ sprint.sprintNumber }}</td>
                <td>{{ sprint.name }}</td>
                <td>{{ sprint.project.title }}</td>
                <td>
                    {% if sprint.assignedTo %}
                        {{ sprint.assignedTo.name }}
                    {% else %}
                        Entire Team
                    {% endif %}
                </td>
                <td>{{ sprint.startDate|date('d/m/Y') }}</td>
                <td>{{ sprint.endDate|date('d/m/Y') }}</td>
                <td>{{ sprint.tasks|length }}</td>
                <td>
                    <span class="status-badge status-{{ sprint.status.value }}">
                        {{ sprint.status.value|upper }}
                    </span>
                </td>
            </tr>
            {% endfor %}
        </tbody>
    </table>

    <!-- Footer -->
    <div class="footer">
        <p>Smart PFE - Project Management System</p>
        <p>© {{ "now"|date("Y") }} All rights reserved</p>
    </div>
</body>
</html>
```

**What it does:**
1. Creates HTML structure for PDF
2. Uses inline CSS (required for PDF rendering)
3. Displays sprint data in a professional table format
4. Shows statistics, dates, assignments, and status badges

---

### 4. Configuration

**File:** `config/packages/knp_snappy.yaml`

```yaml
knp_snappy:
    pdf:
        enabled: true
        binary: '"%env(WKHTMLTOPDF_PATH)%"'
        options: []
```

**File:** `.env`

```env
# Path to wkhtmltopdf executable
WKHTMLTOPDF_PATH="C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"
WKHTMLTOIMAGE_PATH="C:\Program Files\wkhtmltopdf\bin\wkhtmltoimage.exe"
```

---

## 🎯 How to Use

### For Supervisors

1. Navigate to: http://127.0.0.1:8000/supervisor/sprints
2. Click the "Export to PDF" button
3. PDF downloads automatically with filename: `sprints_report_2026-02-23.pdf`

**Route:** `GET /supervisor/sprints/export/pdf`

### For Students

1. Navigate to: http://127.0.0.1:8000/student/sprints
2. Click the "Export to PDF" button
3. PDF downloads with student's sprints

**Route:** `GET /student/sprints/export/pdf`

---

## 📊 PDF Content

The generated PDF includes:

### Header Section
- Report title
- Supervisor/Student name
- Generation date and time

### Statistics Dashboard
- Total sprints count
- Planned sprints count
- Active sprints count
- Closed sprints count

### Assignment Distribution
- Individual assignments count
- Team sprints count

### Sprints Table
For each sprint:
- Sprint number
- Sprint name
- Project name
- Assigned student (or "Entire Team")
- Start date
- End date
- Number of tasks
- Status badge (color-coded)
- Sprint goal (if available)

### Footer
- System name
- Copyright notice

---

## 🔍 Technical Details

### Why KnpSnappy + wkhtmltopdf?

**Advantages:**
- ✅ Better CSS support than Dompdf
- ✅ Handles complex layouts
- ✅ Supports modern HTML5/CSS3
- ✅ Fast rendering
- ✅ Professional output quality
- ✅ Supports images and fonts

**Installation:**
1. Download wkhtmltopdf: https://wkhtmltopdf.org/downloads.html
2. Install to: `C:\Program Files\wkhtmltopdf\`
3. Set path in `.env`
4. Install Symfony bundle: `composer require knplabs/knp-snappy-bundle`

### PDF Options Explained

```php
[
    'page-size' => 'A4',              // Paper size
    'orientation' => 'Portrait',       // Portrait or Landscape
    'margin-top' => '10mm',           // Top margin
    'margin-right' => '10mm',         // Right margin
    'margin-bottom' => '10mm',        // Bottom margin
    'margin-left' => '10mm',          // Left margin
    'encoding' => 'UTF-8',            // Character encoding
    'enable-local-file-access' => true // Allow local images/CSS
]
```

---

## 🎨 Styling Tips for PDF

### ✅ DO:
- Use inline CSS or `<style>` tags
- Use absolute units (px, mm, pt)
- Use web-safe fonts (Arial, Times, Courier)
- Use simple layouts (tables, divs)
- Test with different data volumes

### ❌ DON'T:
- Don't use external CSS files
- Don't use JavaScript
- Don't use complex flexbox/grid
- Don't use relative units (%, em, rem)
- Don't use custom fonts without embedding

---

## 🧪 Testing

### Test Script

**File:** `test_supervisor_sprint_pdf.php`

```php
<?php
// Test PDF generation
require_once __DIR__.'/vendor/autoload.php';

use Symfony\Component\HttpClient\HttpClient;

$client = HttpClient::create();

echo "Testing Supervisor Sprint PDF Export...\n";

$response = $client->request('GET', 'http://127.0.0.1:8000/supervisor/sprints/export/pdf');

if ($response->getStatusCode() === 200) {
    $content = $response->getContent();
    file_put_contents('test_sprint_report.pdf', $content);
    echo "✅ PDF generated successfully!\n";
    echo "   File saved: test_sprint_report.pdf\n";
} else {
    echo "❌ Failed: " . $response->getStatusCode() . "\n";
}
```

**Run:** `php test_supervisor_sprint_pdf.php`

---

## 🐛 Troubleshooting

### Issue: "wkhtmltopdf not found"

**Solution:**
1. Install wkhtmltopdf
2. Update `.env` with correct path
3. Clear cache: `php bin/console cache:clear`

### Issue: "PDF is blank"

**Solution:**
1. Check Twig template syntax
2. Verify data is being passed
3. Check for JavaScript errors (remove JS from template)
4. Use inline CSS only

### Issue: "Images not showing"

**Solution:**
1. Use absolute paths for images
2. Enable `enable-local-file-access` option
3. Or use base64-encoded images

### Issue: "Fonts not rendering"

**Solution:**
1. Use web-safe fonts
2. Or install fonts on server
3. Or embed fonts with `@font-face`

---

## 📝 Adding New PDF Exports

### Step 1: Add method to PdfGeneratorService

```php
public function generateMyCustomPdf(array $data): string
{
    $html = $this->twig->render('pdf/my_custom.html.twig', [
        'data' => $data,
    ]);
    
    return $this->knpSnappyPdf->getOutputFromHtml($html, [
        'page-size' => 'A4',
        'orientation' => 'Portrait',
        // ... options
    ]);
}
```

### Step 2: Create Twig template

**File:** `templates/pdf/my_custom.html.twig`

```html
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        /* Your inline CSS */
    </style>
</head>
<body>
    <!-- Your content -->
</body>
</html>
```

### Step 3: Add controller route

```php
#[Route('/export/my-custom-pdf', name: 'my_custom_export_pdf')]
public function exportMyCustomPdf(PdfGeneratorService $pdfGenerator): Response
{
    $data = /* fetch your data */;
    
    $pdfContent = $pdfGenerator->generateMyCustomPdf($data);
    
    return new Response(
        $pdfContent,
        Response::HTTP_OK,
        [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="my_report.pdf"',
        ]
    );
}
```

### Step 4: Add button in template

```html
<a href="{{ path('my_custom_export_pdf') }}" class="btn btn-primary">
    <i class="fas fa-file-pdf"></i> Export to PDF
</a>
```

---

## 🎓 Summary

**The PDF export system works in 5 steps:**

1. **User clicks button** → Triggers GET request to export route
2. **Controller fetches data** → Gets sprints, calculates stats
3. **Service renders HTML** → Twig template with data
4. **wkhtmltopdf converts** → HTML → PDF binary
5. **Browser downloads** → PDF file with proper headers

**Key Files:**
- Service: `src/Service/PdfGeneratorService.php`
- Controller: `src/Controller/SupervisorSprintController.php`
- Template: `templates/pdf/sprint_list.html.twig`
- Config: `config/packages/knp_snappy.yaml`

**Technologies:**
- KnpSnappyBundle (Symfony integration)
- wkhtmltopdf (HTML to PDF converter)
- Twig (Template engine)

---

## 📚 Additional Resources

- KnpSnappyBundle: https://github.com/KnpLabs/KnpSnappyBundle
- wkhtmltopdf: https://wkhtmltopdf.org/
- Symfony Response: https://symfony.com/doc/current/components/http_foundation.html

---

**Created:** February 23, 2026
**System:** Smart PFE - Project Management System
