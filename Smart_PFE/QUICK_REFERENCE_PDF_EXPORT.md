# Quick Reference - PDF Export with KnpSnappy

## How It Works

### Bundle Used
**KnpSnappyBundle** - Uses wkhtmltopdf binary to convert HTML to PDF

### Configuration
```yaml
# config/packages/knp_snappy.yaml
knp_snappy:
    pdf:
        binary: '"%env(WKHTMLTOPDF_PATH)%"'
```

### Service
```php
// src/Service/PdfGeneratorService.php
class PdfGeneratorService
{
    public function __construct(
        private Environment $twig,
        private Pdf $knpSnappyPdf  // ← KnpSnappy injected
    ) {}
}
```

## Export URLs

### Student
```
GET /student/sprints/export/pdf
```
- Downloads: `my_sprints_YYYY-MM-DD.pdf`
- Shows: Assigned sprints + team sprints

### Supervisor
```
GET /supervisor/sprints/export/pdf
```
- Downloads: `sprints_report_YYYY-MM-DD.pdf`
- Shows: All sprints from supervised projects
- Includes: Assignment details per sprint

## How to Use in Controller

```php
public function exportPdf(PdfGeneratorService $pdfGenerator): Response
{
    // Get your data
    $sprints = $this->sprintRepository->findAll();
    $stats = ['total' => count($sprints)];
    
    // Generate PDF
    $pdfContent = $pdfGenerator->generateSprintListPdf(
        $sprints,
        $stats,
        'Supervisor Name'
    );
    
    // Return as download
    return new Response(
        $pdfContent,
        Response::HTTP_OK,
        [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="report.pdf"',
        ]
    );
}
```

## Available Methods

```php
// Single project
$pdfGenerator->generateProjectPdf($project);

// Multiple projects
$pdfGenerator->generateProjectListPdf($projects, $stats);

// Comments
$pdfGenerator->generateCommentListPdf($comments, $stats);

// Sprints (Student & Supervisor)
$pdfGenerator->generateSprintListPdf($sprints, $stats, $supervisorName);
```

## PDF Template Location
```
templates/pdf/
├── sprint_list.html.twig    ← Used for both student & supervisor
├── project.html.twig
├── project_list.html.twig
└── comment_list.html.twig
```

## Testing
```bash
# Test supervisor sprint PDF
php test_supervisor_sprint_pdf.php

# Expected output:
# ✓ Binary found!
# ✓ PDF generated successfully!
# ✓ File saved as: test_supervisor_sprint_20260223_HHMMSS.pdf
```

## Common Issues

### Path with spaces not working
**Fix:** Quote the path in .env
```env
WKHTMLTOPDF_PATH="C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe"
```

### Encoding issues (? characters)
**Fix:** Remove emoji characters from templates

### Cache issues
**Fix:** Clear cache after config changes
```bash
php bin/console cache:clear
```

## Key Differences: Dompdf vs KnpSnappy

| Feature | Dompdf | KnpSnappy |
|---------|--------|-----------|
| Engine | PHP-based | WebKit (wkhtmltopdf) |
| CSS Support | Limited | Full CSS3 |
| Rendering Quality | Good | Excellent |
| Speed | Fast | Moderate |
| Setup | Composer only | Requires binary |
| Special Characters | Issues | Better support |

## Why We Migrated

1. ✅ Better CSS rendering (gradients, flexbox, etc.)
2. ✅ No emoji encoding issues
3. ✅ Professional output quality
4. ✅ Consistent with browser rendering
5. ✅ Better UTF-8 support

## Status
✅ All PDF exports now use KnpSnappyBundle
