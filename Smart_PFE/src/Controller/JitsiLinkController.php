<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

class JitsiLinkController extends AbstractController
{
    #[Route('/api/generate-jitsi-link', name: 'api_generate_jitsi_link', methods: ['POST'])]
    public function generateJitsiLink(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $projectTitle = $data['projectTitle'] ?? 'Meeting';
        
        // Nettoyer le nom du projet
        $projectTitle = strtolower($projectTitle);
        $projectTitle = preg_replace('/[^a-z0-9]+/', '-', $projectTitle);
        $projectTitle = trim($projectTitle, '-');
        $projectTitle = substr($projectTitle, 0, 30);
        $projectTitle = $projectTitle ?: 'meeting';
        
        // Générer une chaîne aléatoire
        $randomString = bin2hex(random_bytes(4));
        
        // Créer le nom de la salle (sans l'ID du meeting car il n'existe pas encore)
        $roomName = sprintf('%s-%s', $projectTitle, $randomString);
        
        // Générer le lien Jitsi Meet
        $meetLink = 'https://meet.jit.si/' . $roomName;
        
        return new JsonResponse([
            'success' => true,
            'link' => $meetLink
        ]);
    }
}
