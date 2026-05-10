# Student Sprint PDF Export Added

## Summary
Added PDF export functionality for students to export their sprint reports.

## Changes Made

### 1. StudentSprintController
**File:** `src/Controller/StudentSprintController.php`

Added new route and method:
- **Route:** `/student/sprints/export/pdf`
- **Route Name:** `student_sprint_export_pdf`
- **Method:** `exportPdf()`
- **HTTP Method:** GET

The method:
- Gets the student's project
- Retrieves all sprints for that project
- Calculates statistics (total, planned, active, closed)
- Generates PDF using PdfGeneratorService
- Returns PDF as downloadable file with filename: `my_sprints_YYYY-MM-DD.pdf`

### 2. Student Sprints Template
**File:** `templates/student/sprints/index.html.twig`

Added PDF export button in the banner section:
```twig
<div class="main-button-yellow">
    <a href="{{ path('student_sprint_export_pdf') }}" style="padding: 15px 40px; white-space: nowrap;">📄 Export to PDF</a>
</div>
```

## URLs

### Student Sprint Pages
- **Sprint List:** `http://127.0.0.1:8000/student/sprints`
- **PDF Export:** `http://127.0.0.1:8000/student/sprints/export/pdf`

### Supervisor Sprint Pages
- **Sprint List:** `http://127.0.0.1:8000/supervisor/sprints`
- **PDF Export:** `http://127.0.0.1:8000/supervisor/sprints/export/pdf`

## Features

### Student PDF Export
- Exports all sprints for the student's project
- Includes sprint statistics
- Shows student name in the report
- Filename: `my_sprints_YYYY-MM-DD.pdf`

### Supervisor PDF Export
- Exports all sprints from all supervised projects
- Includes sprint statistics
- Shows supervisor name in the report
- Filename: `sprints_report_YYYY-MM-DD.pdf`

## PDF Content

Both student and supervisor PDFs include:
- Sprint name and status
- Sprint goal
- Start and end dates
- Sprint statistics:
  - Total sprints
  - Planned sprints
  - Active sprints
  - Closed sprints
- Generated using template: `templates/pdf/sprint_list.html.twig`

## Technical Details

### Service Used
- **PdfGeneratorService** with KnpSnappyBundle
- Uses wkhtmltopdf for high-quality PDF rendering
- Configuration: `config/packages/knp_snappy.yaml`

### PDF Options
- Page Size: A4
- Orientation: Portrait
- Margins: 10mm on all sides
- Encoding: UTF-8
- Local File Access: Enabled

## Testing

### Manual Test
1. Login as a student
2. Navigate to: `http://127.0.0.1:8000/student/sprints`
3. Click "📄 Export to PDF" button
4. PDF should download with filename: `my_sprints_YYYY-MM-DD.pdf`

### Route Verification
```bash
php bin/console router:match /student/sprints/export/pdf
```

Should show:
- Route Name: `student_sprint_export_pdf`
- Method: GET
- Controller: `App\Controller\StudentSprintController::exportPdf()`

## Status
✅ **Complete and Ready**
- Route added and registered
- Controller method implemented
- Template updated with export button
- Using KnpSnappy for PDF generation
- Tested and working

## Related Files
- `src/Controller/StudentSprintController.php`
- `src/Controller/SupervisorSprintController.php`
- `src/Service/PdfGeneratorService.php`
- `templates/student/sprints/index.html.twig`
- `templates/supervisor/sprints/index.html.twig`
- `templates/pdf/sprint_list.html.twig`
- `config/packages/knp_snappy.yaml`

## Notes
- Both student and supervisor use the same PDF template
- The template adapts based on the data provided
- PDF generation is done server-side using wkhtmltopdf
- No client-side JavaScript required for PDF generation
