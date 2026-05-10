<?php

namespace App\Controller;

use App\Repository\CandidatureRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DoctrineDoctorTestController extends AbstractController
{
    #[Route('/doctrine-doctor-test', name: 'doctrine_doctor_test')]
    public function test(CandidatureRepository $candidatureRepository): Response
    {
        // Exécuter quelques requêtes pour tester le profiler
        $candidatures = $candidatureRepository->findAll();
        $count = count($candidatures);
        
        return $this->render('doctrine_doctor_test.html.twig', [
            'count' => $count,
            'candidatures' => array_slice($candidatures, 0, 5),
        ]);
    }
}
