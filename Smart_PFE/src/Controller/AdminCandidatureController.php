<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Form\AdminCandidatureStatusType;
use App\Repository\CandidatureRepository;
use App\Repository\EstablishmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/candidatures')]
#[IsGranted('ROLE_ADMIN')]
class AdminCandidatureController extends AbstractController
{
    public function __construct(
        private CandidatureRepository $candidatureRepository,
        private EstablishmentRepository $establishmentRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'admin_candidatures', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'establishment_id' => $request->query->get('establishment_id', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $candidatures = $this->candidatureRepository->findForAdmin($filters);
        $stats = $this->candidatureRepository->getStatsForAdmin();
        $establishments = $this->establishmentRepository->findBy([], ['name' => 'ASC']);

        return $this->render('admin/candidatures/index.html.twig', [
            'candidatures' => $candidatures,
            'filters' => $filters,
            'stats' => $stats,
            'establishments' => $establishments,
        ]);
    }

    #[Route('/api', name: 'admin_candidatures_api', methods: ['GET'])]
    public function apiIndex(Request $request): Response
    {
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'establishment_id' => $request->query->get('establishment_id', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $candidatures = $this->candidatureRepository->findForAdmin($filters);
        $stats = $this->candidatureRepository->getStatsForAdmin();

        $candidaturesData = [];
        foreach ($candidatures as $candidature) {
            $candidaturesData[] = [
                'id' => $candidature->getId(),
                'student' => [
                    'name' => $candidature->getStudent()->getName(),
                    'email' => $candidature->getStudent()->getEmail(),
                ],
                'offer' => $candidature->getOffer()->getTitle(),
                'establishment' => $candidature->getOffer()->getEstablishment()->getName(),
                'status' => $candidature->getStatus()->value,
                'createdAt' => $candidature->getCreatedAt()->format('d/m/Y H:i'),
                'csrfToken' => $this->container->get('security.csrf.token_manager')->getToken('admin_delete_candidature' . $candidature->getId())->getValue(),
            ];
        }

        return $this->json([
            'candidatures' => $candidaturesData,
            'stats' => $stats,
        ]);
    }

    #[Route('/{id}', name: 'admin_candidature_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Candidature $candidature): Response
    {
        return $this->render('admin/candidatures/show.html.twig', [
            'candidature' => $candidature,
        ]);
    }

    #[Route('/{id}/status', name: 'admin_candidature_status', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function forceStatus(Request $request, Candidature $candidature): Response
    {
        $form = $this->createForm(AdminCandidatureStatusType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Statut de la candidature mis à jour (action exceptionnelle).');
            return $this->redirectToRoute('admin_candidature_show', ['id' => $candidature->getId()]);
        }

        return $this->render('admin/candidatures/status.html.twig', [
            'candidature' => $candidature,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_candidature_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Candidature $candidature): Response
    {
        if ($this->isCsrfTokenValid('admin_delete_candidature' . $candidature->getId(), (string) $request->request->get('_token'))) {
            $this->entityManager->remove($candidature);
            $this->entityManager->flush();
            
            // Check if it's an AJAX request
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => true, 'message' => 'Candidature deleted successfully.']);
            }
            
            $this->addFlash('success', 'Candidature supprimée.');
        }

        return $this->redirectToRoute('admin_candidatures');
    }
}
