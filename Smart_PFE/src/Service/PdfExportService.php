<?php

namespace App\Service;

use App\Entity\Project;
use App\Repository\SprintRepository;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

class PdfExportService
{
    public function __construct(
        private Environment $twig,
        private SprintRepository $sprintRepository
    ) {
    }

    public function generateProjectReport(Project $project): Response
    {
        // Fetch sprints for this project
        $sprints = $this->sprintRepository->findBy(
            ['project' => $project],
            ['sprintNumber' => 'ASC']
        );

        // Render HTML template
        $html = $this->twig->render('pdf/project_report.html.twig', [
            'project' => $project,
            'sprints' => $sprints,
            'generatedAt' => new \DateTime(),
        ]);

        // Create response with HTML that can be printed as PDF
        $response = new Response($html);
        $response->headers->set('Content-Type', 'text/html');
        
        return $response;
    }
}
