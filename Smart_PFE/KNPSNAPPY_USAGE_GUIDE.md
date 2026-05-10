# KnpSnappyBundle - Usage Guide

## Installation Status
✅ **KnpSnappyBundle is successfully installed and configured!**

## Configuration Details

### 1. Composer Package
- Package: `knplabs/knp-snappy-bundle` v1.10
- Already installed in `composer.json`

### 2. Bundle Registration
- Registered in `config/bundles.php`
- Active for all environments

### 3. Configuration File
- Location: `config/packages/knp_snappy.yaml`
- PDF generation: Enabled
- Image generation: Enabled

### 4. Environment Variables
- `WKHTMLTOPDF_PATH`: `C:/Program Files/wkhtmltopdf/bin/wkhtmltopdf.exe`
- `WKHTMLTOIMAGE_PATH`: `C:/Program Files/wkhtmltopdf/bin/wkhtmltoimage.exe`
- Configured in `.env` file

### 5. Binary Verification
- wkhtmltopdf version: 0.12.6 (with patched qt)
- Binary exists and is executable

## Usage Examples

### Basic Usage in Controller

```php
<?php

namespace App\Controller;

use Knp\Bundle\SnappyBundle\Snappy\Response\PdfResponse;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class PdfController extends AbstractController
{
    #[Route('/pdf/generate', name: 'pdf_generate')]
    public function generatePdf(Pdf $pdf): Response
    {
        // Generate PDF from HTML string
        $html = '<h1>Hello World</h1><p>This is a PDF generated with KnpSnappy!</p>';
        
        return new PdfResponse(
            $pdf->getOutputFromHtml($html),
            'document.pdf'
        );
    }
    
    #[Route('/pdf/from-template', name: 'pdf_from_template')]
    public function generateFromTemplate(Pdf $pdf): Response
    {
        // Generate PDF from Twig template
        $html = $this->renderView('pdf/my_template.html.twig', [
            'title' => 'My Document',
            'content' => 'Some content here'
        ]);
        
        return new PdfResponse(
            $pdf->getOutputFromHtml($html),
            'my-document.pdf'
        );
    }
    
    #[Route('/pdf/from-url', name: 'pdf_from_url')]
    public function generateFromUrl(Pdf $pdf): Response
    {
        // Generate PDF from URL
        return new PdfResponse(
            $pdf->getOutput('https://symfony.com'),
            'symfony.pdf'
        );
    }
}
```

### Advanced Usage with Options

```php
<?php

namespace App\Controller;

use Knp\Bundle\SnappyBundle\Snappy\Response\PdfResponse;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AdvancedPdfController extends AbstractController
{
    #[Route('/pdf/advanced', name: 'pdf_advanced')]
    public function generateAdvancedPdf(Pdf $pdf): Response
    {
        $html = $this->renderView('pdf/advanced_template.html.twig', [
            'data' => ['item1', 'item2', 'item3']
        ]);
        
        // Set custom options
        $pdf->setOptions([
            'page-size' => 'A4',
            'orientation' => 'Portrait',
            'margin-top' => 10,
            'margin-right' => 10,
            'margin-bottom' => 10,
            'margin-left' => 10,
            'encoding' => 'UTF-8',
            'enable-local-file-access' => true,
            'footer-center' => 'Page [page] of [topage]',
            'footer-font-size' => 8,
        ]);
        
        return new PdfResponse(
            $pdf->getOutputFromHtml($html),
            'advanced-document.pdf'
        );
    }
}
```

### Using in a Service

```php
<?php

namespace App\Service;

use Knp\Snappy\Pdf;
use Twig\Environment;

class MyPdfService
{
    public function __construct(
        private Pdf $pdf,
        private Environment $twig
    ) {}
    
    public function generateReport(array $data): string
    {
        $html = $this->twig->render('pdf/report.html.twig', [
            'data' => $data
        ]);
        
        $this->pdf->setOptions([
            'page-size' => 'A4',
            'margin-top' => 15,
            'margin-bottom' => 15,
            'header-html' => $this->twig->render('pdf/_header.html.twig'),
            'footer-html' => $this->twig->render('pdf/_footer.html.twig'),
        ]);
        
        return $this->pdf->getOutputFromHtml($html);
    }
    
    public function saveReportToFile(array $data, string $filepath): void
    {
        $html = $this->twig->render('pdf/report.html.twig', [
            'data' => $data
        ]);
        
        $this->pdf->generateFromHtml($html, $filepath);
    }
}
```

### Updating Your Existing PdfGeneratorService

You can update `src/Service/PdfGeneratorService.php` to use KnpSnappy instead of Dompdf:

```php
<?php

namespace App\Service;

use App\Entity\Project;
use Knp\Snappy\Pdf;
use Twig\Environment;

class PdfGeneratorService
{
    public function __construct(
        private Environment $twig,
        private Pdf $pdf
    ) {}

    public function generateProjectPdf(Project $project): string
    {
        $html = $this->twig->render('pdf/project.html.twig', [
            'project' => $project,
        ]);
        
        $this->pdf->setOptions([
            'page-size' => 'A4',
            'orientation' => 'portrait',
            'margin-top' => 10,
            'margin-bottom' => 10,
            'encoding' => 'UTF-8',
        ]);
        
        return $this->pdf->getOutputFromHtml($html);
    }

    public function generateProjectListPdf(array $projects, array $stats = []): string
    {
        $html = $this->twig->render('pdf/project_list.html.twig', [
            'projects' => $projects,
            'stats' => $stats,
        ]);
        
        $this->pdf->setOptions([
            'page-size' => 'A4',
            'orientation' => 'portrait',
        ]);
        
        return $this->pdf->getOutputFromHtml($html);
    }
}
```

## Common Options

### Page Settings
- `page-size`: A4, Letter, Legal, etc.
- `orientation`: Portrait or Landscape
- `dpi`: Resolution (default: 96)

### Margins
- `margin-top`: Top margin in mm
- `margin-right`: Right margin in mm
- `margin-bottom`: Bottom margin in mm
- `margin-left`: Left margin in mm

### Headers & Footers
- `header-html`: Path to header HTML file
- `footer-html`: Path to footer HTML file
- `header-center`: Text for header center
- `footer-center`: Text for footer center (use [page] and [topage] for page numbers)

### Other Options
- `encoding`: UTF-8, ISO-8859-1, etc.
- `enable-local-file-access`: Allow access to local files
- `javascript-delay`: Delay in milliseconds before rendering
- `no-stop-slow-scripts`: Don't stop slow scripts

## Testing

Run the test script to verify configuration:
```bash
php test_knp_snappy.php
```

## Troubleshooting

### Issue: Binary not found
- Verify the path in `.env` file
- Ensure wkhtmltopdf is installed at the specified location

### Issue: Permission denied
- On Windows, this is usually not an issue
- On Linux/Mac, ensure the binary has execute permissions

### Issue: PDF generation fails
- Check Symfony logs: `var/log/dev.log`
- Enable debug mode in `knp_snappy.yaml`
- Verify HTML is valid

## Resources

- [KnpSnappyBundle Documentation](https://github.com/KnpLabs/KnpSnappyBundle)
- [wkhtmltopdf Documentation](https://wkhtmltopdf.org/usage/wkhtmltopdf.txt)
- [Symfony PDF Generation](https://symfony.com/doc/current/components/pdf.html)
