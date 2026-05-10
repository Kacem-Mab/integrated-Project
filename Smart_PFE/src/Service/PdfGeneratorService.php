<?php

namespace App\Service;

use App\Entity\Project;
use Knp\Snappy\Pdf;
use Knp\Snappy\Pdf as KnpSnappyPdf;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;
use Psr\Log\LoggerInterface;

/**
 * Service de génération de PDF
 * Utilise KnpSnappy Bundle (officiel) avec fallback sur DOMPDF
 */
class PdfGeneratorService
{
    public function __construct(
        private Environment $twig,
        private Pdf $knpSnappyPdf,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Générer un PDF avec KnpSnappy (bundle officiel)
     */
    private function generateWithKnpSnappy(string $html): ?string
    {
        if (!$this->knpSnappyPdf) {
            return null;
        }

        try {
            $pdf = $this->knpSnappyPdf->getOutputFromHtml($html);
            
            $this->logger->info('PDF generated with KnpSnappy Bundle (official)', [
                'size' => strlen($pdf)
            ]);
            
            return $pdf;
        } catch (\Exception $e) {
            $this->logger->error('KnpSnappy Bundle PDF generation failed', [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Générer un PDF avec DOMPDF (fallback)
     */
    private function generateWithDompdf(string $html): string
    {
        // Générer le HTML depuis un template Twig
        $html = $this->twig->render('pdf/project.html.twig', [
            'project' => $project,
        ]);
        
        // Generate PDF using KnpSnappy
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
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        $this->logger->info('PDF generated with DOMPDF (fallback)');
        return $dompdf->output();
    }

    /**
     * Générer un PDF (utilise KnpSnappy Bundle si disponible, sinon DOMPDF)
     */
    private function generatePdf(string $html): string
    {
        // Générer le HTML depuis un template Twig
        // Essayer KnpSnappy Bundle d'abord (meilleure qualité)
        $pdf = $this->generateWithKnpSnappy($html);
        
        // Fallback sur DOMPDF si KnpSnappy échoue
        if ($pdf === null) {
            $pdf = $this->generateWithDompdf($html);
        }
        
        return $pdf;
    }

    public function generateProjectPdf(Project $project): string
    {
        $html = $this->twig->render('pdf/project.html.twig', [
            'project' => $project,
        ]);
        
        return $this->generatePdf($html);
    }

    public function generateProjectListPdf(array $projects, array $stats = []): string
    {
        $html = $this->twig->render('pdf/project_list.html.twig', [
            'projects' => $projects,
            'stats' => $stats,
        ]);
        
        // Generate PDF using KnpSnappy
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
        return $this->generatePdf($html);
    }

    public function generateCommentListPdf(array $comments, array $stats = []): string
    {
        // Générer le HTML depuis un template Twig
        $html = $this->twig->render('pdf/comment_list.html.twig', [
            'comments' => $comments,
            'stats' => $stats,
        ]);
        
        // Generate PDF using KnpSnappy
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
        return $this->generatePdf($html);
    }

    public function generateCommentsByElementPdf(array $comments, string $type, int $elementId): string
    {
        // Générer le HTML depuis un template Twig
        $html = $this->twig->render('pdf/comments_by_element.html.twig', [
            'comments' => $comments,
            'type' => $type,
            'elementId' => $elementId,
        ]);
        
        // Generate PDF using KnpSnappy (migrated from Dompdf)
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
        return $this->generatePdf($html);
    }

    public function generateSprintListPdf(array $sprints, array $stats = [], ?string $supervisorName = null, string $userRole = 'Supervisor'): string
    {
        // Générer le HTML depuis un template Twig
        $html = $this->twig->render('pdf/sprint_list.html.twig', [
            'sprints' => $sprints,
            'stats' => $stats,
            'supervisorName' => $supervisorName,
            'userRole' => $userRole,
        ]);
        
        // Generate PDF using KnpSnappy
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
        return $this->generatePdf($html);
    }

    /**
     * Vérifier si KnpSnappy Bundle est disponible
     */
    public function isKnpSnappyAvailable(): bool
    {
        return $this->knpSnappyPdf !== null;
    }

    /**
     * Obtenir l'instance KnpSnappy Bundle
     */
    public function getKnpSnappy(): ?KnpSnappyPdf
    {
        return $this->knpSnappyPdf;
    }
}
