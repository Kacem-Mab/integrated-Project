# KnpSnappy PDF Migration Complete

## Summary
Successfully migrated PDF generation from Dompdf to KnpSnappyBundle for sprint exports.

## Changes Made

### 1. PdfGeneratorService Updated
**File:** `src/Service/PdfGeneratorService.php`

- Replaced Dompdf with Knp\Snappy\Pdf
- Updated all 5 PDF generation methods:
  - `generateProjectPdf()`
  - `generateProjectListPdf()`
  - `generateCommentListPdf()`
  - `generateCommentsByElementPdf()`
  - `generateSprintListPdf()` ← Used by sprint exports

### 2. Configuration
**File:** `config/packages/knp_snappy.yaml`

```yaml
knp_snappy:
    pdf:
        enabled:    true
        binary:     '"C:\Program Files\wkhtmltopdf\bin\wkhtmltopdf.exe"'
        options:    []
    image:
        enabled:    true
        binary:     '"C:\Program Files\wkhtmltopdf\bin\wkhtmltoimage.exe"'
        options:    []
```

**Important:** The binary path is wrapped in quotes to handle Windows paths with spaces.

### 3. Environment Variables
**File:** `.env`

```env
WKHTMLTOPDF_PATH="C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe"
WKHTMLTOIMAGE_PATH="C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltoimage.exe"
```

## Affected Routes

### Supervisor Sprint PDF Export
- **URL:** `http://127.0.0.1:8000/supervisor/sprints`
- **Route:** `supervisor_sprint_export_pdf`
- **Controller:** `SupervisorSprintController::exportPdf()`
- **Button:** "📄 Export to PDF" (visible in supervisor sprints index page)

### Student Sprints
- **URL:** `http://127.0.0.1:8000/student/sprints`
- **Note:** No PDF export button currently exists for students
- **Service Ready:** If you add a PDF export button for students, the service is ready to use

## PDF Generation Features

### Current Configuration
- Page Size: A4
- Orientation: Portrait
- Margins: 10mm on all sides
- Encoding: UTF-8
- Local File Access: Enabled

### What Gets Exported
The sprint PDF includes:
- Sprint list with details
- Statistics (total, planned, active, closed)
- Supervisor name
- Generated from template: `templates/pdf/sprint_list.html.twig`

## Testing

### Test Files Created
1. `test_knp_snappy.php` - Verifies wkhtmltopdf binary is accessible
2. `test_pdf_generation.php` - Tests actual PDF generation

### Run Tests
```bash
php test_knp_snappy.php
php test_pdf_generation.php
```

Both tests should pass with ✓ success messages.

## Advantages of KnpSnappy over Dompdf

1. **Better Rendering:** Uses wkhtmltopdf (WebKit engine) for accurate HTML/CSS rendering
2. **CSS Support:** Full CSS3 support including flexbox, grid, etc.
3. **Performance:** Generally faster for complex documents
4. **Headers/Footers:** Built-in support for page headers and footers
5. **JavaScript:** Can execute JavaScript before rendering (if needed)

## Usage in Controllers

The service is already integrated. Example from SupervisorSprintController:

```php
public function exportPdf(): Response
{
    // ... get sprints and stats ...
    
    $pdfContent = $this->pdfGenerator->generateSprintListPdf(
        $allSprints,
        $stats,
        $supervisor->getName()
    );
    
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

## Next Steps (Optional)

### Add PDF Export for Students
If you want to add PDF export for students:

1. Add route in `StudentSprintController`:
```php
#[Route('/export/pdf', name: 'student_sprint_export_pdf', methods: ['GET'])]
public function exportPdf(): Response
{
    $student = $this->getUser();
    
    // Get student's sprints
    $sprints = $this->sprintRepository->findBy(
        ['createdBy' => $student],
        ['sprintNumber' => 'DESC']
    );
    
    // Calculate stats
    $stats = [
        'total' => count($sprints),
        'planned' => count(array_filter($sprints, fn($s) => $s->getStatus()->value === 'planned')),
        'active' => count(array_filter($sprints, fn($s) => $s->getStatus()->value === 'active')),
        'closed' => count(array_filter($sprints, fn($s) => $s->getStatus()->value === 'closed')),
    ];
    
    $pdfContent = $this->pdfGenerator->generateSprintListPdf(
        $sprints,
        $stats,
        $student->getName()
    );
    
    return new Response(
        $pdfContent,
        Response::HTTP_OK,
        [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="my_sprints_' . date('Y-m-d') . '.pdf"',
        ]
    );
}
```

2. Add button in `templates/student/sprints/index.html.twig`:
```twig
<div class="main-button-yellow">
    <a href="{{ path('student_sprint_export_pdf') }}" style="padding: 15px 40px; white-space: nowrap;">📄 Export to PDF</a>
</div>
```

## Troubleshooting

### Issue: PDF generation fails
- Clear cache: `php bin/console cache:clear`
- Verify wkhtmltopdf is installed: `php test_knp_snappy.php`
- Check logs: `var/log/dev.log`

### Issue: Blank PDF or rendering issues
- Check the HTML template is valid
- Ensure CSS is inline or accessible
- Enable local file access in options (already enabled)

### Issue: Path errors on Windows
- Ensure the binary path is wrapped in quotes in the config
- Use double backslashes in .env file

## Status
✅ **Migration Complete and Tested**
- PdfGeneratorService updated
- Configuration set for Windows
- Tests passing
- Supervisor sprint PDF export working
- Ready for production use

## Files Modified
- `src/Service/PdfGeneratorService.php`
- `config/packages/knp_snappy.yaml`
- `.env`

## Files Created
- `test_knp_snappy.php`
- `test_pdf_generation.php`
- `KNPSNAPPY_USAGE_GUIDE.md`
- `KNPSNAPPY_PDF_MIGRATION_COMPLETE.md`
