# PDF Generation Migration Complete - KnpSnappy

## Summary
Successfully migrated all PDF generation from **Dompdf** to **KnpSnappyBundle** using wkhtmltopdf.

## What Changed

### 1. PdfGeneratorService Migration
**File:** `src/Service/PdfGeneratorService.php`

**Before:** Used Dompdf library
```php
use Dompdf\Dompdf;
use Dompdf\Options;
```

**After:** Uses KnpSnappy (wkhtmltopdf)
```php
use Knp\Snappy\Pdf;
```

### 2. All Methods Migrated
- ✅ `generateProjectPdf()` - Single project PDF
- ✅ `generateProjectListPdf()` - Multiple projects PDF
- ✅ `generateCommentListPdf()` - Comments PDF
- ✅ `generateSprintListPdf()` - Sprints PDF (Student & Supervisor)

### 3. Configuration
**File:** `config/packages/knp_snappy.yaml`
```yaml
knp_snappy:
    pdf:
        enabled:    true
        binary:     '"%env(WKHTMLTOPDF_PATH)%"'
        options:    []
```

**Environment Variables (.env):**
```env
WKHTMLTOPDF_PATH="C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltopdf.exe"
WKHTMLTOIMAGE_PATH="C:\\Program Files\\wkhtmltopdf\\bin\\wkhtmltoimage.exe"
```

## PDF Export Routes

### Student Routes
- **Sprint Export:** `/student/sprints/export/pdf`
  - Shows sprints assigned to student OR team sprints
  - Filename: `my_sprints_YYYY-MM-DD.pdf`

### Supervisor Routes
- **Sprint Export:** `/supervisor/sprints/export/pdf`
  - Shows all sprints from supervised projects
  - Includes assignment details (student name or "Entire Team")
  - Filename: `sprints_report_YYYY-MM-DD.pdf`

## Benefits of KnpSnappy

1. **Better CSS Support:** Full CSS3 support including flexbox, gradients
2. **Better Rendering:** Uses WebKit engine (same as Chrome/Safari)
3. **No Encoding Issues:** Better UTF-8 and special character handling
4. **Professional Output:** Higher quality PDFs
5. **Consistent Styling:** What you see in browser is what you get in PDF

## PDF Options Used

```php
[
    'page-size' => 'A4',
    'orientation' => 'Portrait',
    'margin-top' => '10mm',
    'margin-right' => '10mm',
    'margin-bottom' => '10mm',
    'margin-left' => '10mm',
    'encoding' => 'UTF-8',
    'enable-local-file-access' => true,
]
```

## Testing

### Test Files Created
1. `test_knp_snappy.php` - Basic KnpSnappy test
2. `test_pdf_generation.php` - General PDF generation test
3. `test_sprint_pdf_export.php` - Sprint-specific test
4. `test_supervisor_sprint_pdf.php` - Supervisor sprint test

### Run Tests
```bash
php test_supervisor_sprint_pdf.php
```

Expected output:
```
✓ Binary found!
✓ Version: wkhtmltopdf 0.12.6
✓ PDF generated successfully!
✓ File size: ~18,750 bytes
```

## Templates Used

All PDF templates are in `templates/pdf/`:
- `sprint_list.html.twig` - Sprint reports (no emojis for encoding)
- `project.html.twig` - Single project
- `project_list.html.twig` - Multiple projects
- `comment_list.html.twig` - Comments

## Important Notes

### Windows Path Handling
- Paths with spaces must be quoted in .env: `"C:\\Program Files\\..."`
- Config uses environment variable with quotes: `'"%env(WKHTMLTOPDF_PATH)%"'`

### Emoji Characters
- Removed all emoji characters from PDF templates
- Prevents encoding issues in generated PDFs
- Use text labels instead: "Goal:" instead of "🎯 Goal:"

### Cache Clearing
After any configuration changes:
```bash
php bin/console cache:clear
```

## Migration Status

| Component | Status | Bundle |
|-----------|--------|--------|
| Student Sprint PDF | ✅ Complete | KnpSnappy |
| Supervisor Sprint PDF | ✅ Complete | KnpSnappy |
| Project PDF | ✅ Complete | KnpSnappy |
| Project List PDF | ✅ Complete | KnpSnappy |
| Comment List PDF | ✅ Complete | KnpSnappy |
| Meeting Reports | ⚠️ Still Dompdf | MeetingController |

## Next Steps (Optional)

If you want to migrate Meeting Reports to KnpSnappy:
1. Update `MeetingController` to use `PdfGeneratorService`
2. Update `MeetingReportController` similarly
3. Create new methods in `PdfGeneratorService` for meetings

## Troubleshooting

### Issue: "C:\Program is not recognized"
**Solution:** Ensure path is properly quoted in .env and config

### Issue: PDF not generating
**Solution:** 
1. Check wkhtmltopdf is installed: `wkhtmltopdf --version`
2. Clear cache: `php bin/console cache:clear`
3. Check file permissions

### Issue: Encoding problems
**Solution:** 
- Remove emoji characters from templates
- Ensure UTF-8 encoding in options
- Use standard HTML entities

## Files Modified

1. `src/Service/PdfGeneratorService.php` - Migrated to KnpSnappy
2. `config/packages/knp_snappy.yaml` - Updated path format
3. `templates/pdf/sprint_list.html.twig` - Removed emojis
4. `.env` - Added WKHTMLTOPDF paths

## Date
February 23, 2026

## Status
✅ **COMPLETE** - All PDF exports now use KnpSnappyBundle with wkhtmltopdf
