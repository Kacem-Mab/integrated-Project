<?php

namespace App\Controller;

use App\Entity\ProjectOffer;
use App\Form\AdminOfferStatusType;
use App\Repository\EstablishmentRepository;
use App\Repository\ProjectOfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/offers')]
#[IsGranted('ROLE_ADMIN')]
class AdminProjectOfferController extends AbstractController
{
    public function __construct(
        private ProjectOfferRepository $offerRepository,
        private EstablishmentRepository $establishmentRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'admin_offers', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'establishment_id' => $request->query->get('establishment_id', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $offers = $this->offerRepository->findForAdmin($filters);
        $stats = $this->offerRepository->getStatsForAdmin();
        $establishments = $this->establishmentRepository->findBy([], ['name' => 'ASC']);

        return $this->render('admin/offers/index.html.twig', [
            'offers' => $offers,
            'filters' => $filters,
            'stats' => $stats,
            'establishments' => $establishments,
        ]);
    }

    #[Route('/api', name: 'admin_offers_api', methods: ['GET'])]
    public function apiIndex(Request $request): Response
    {
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'establishment_id' => $request->query->get('establishment_id', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $offers = $this->offerRepository->findForAdmin($filters);
        $stats = $this->offerRepository->getStatsForAdmin();

        $offersData = [];
        foreach ($offers as $offer) {
            $offersData[] = [
                'id' => $offer->getId(),
                'title' => $offer->getTitle(),
                'establishment' => $offer->getEstablishment()->getName(),
                'status' => $offer->getStatus()->value,
                'deadline' => $offer->getDeadline() ? $offer->getDeadline()->format('d/m/Y') : null,
                'candidaturesCount' => $offer->getCandidatures()->count(),
                'csrfToken' => $this->container->get('security.csrf.token_manager')->getToken('admin_delete_offer' . $offer->getId())->getValue(),
            ];
        }

        return $this->json([
            'offers' => $offersData,
            'stats' => $stats,
        ]);
    }

    #[Route('/{id}', name: 'admin_offer_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(ProjectOffer $offer): Response
    {
        $candidatures = $offer->getCandidatures();

        return $this->render('admin/offers/show.html.twig', [
            'offer' => $offer,
            'candidatures' => $candidatures,
        ]);
    }

    #[Route('/{id}/status', name: 'admin_offer_status', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function updateStatus(Request $request, ProjectOffer $offer): Response
    {
        $form = $this->createForm(AdminOfferStatusType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Statut de l\'offre mis à jour.');
            return $this->redirectToRoute('admin_offer_show', ['id' => $offer->getId()]);
        }

        return $this->render('admin/offers/status.html.twig', [
            'offer' => $offer,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_offer_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, ProjectOffer $offer): Response
    {
        if ($this->isCsrfTokenValid('admin_delete_offer' . $offer->getId(), (string) $request->request->get('_token'))) {
            $this->entityManager->remove($offer);
            $this->entityManager->flush();
            
            // Check if it's an AJAX request
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => true, 'message' => 'Offer deleted successfully.']);
            }
            
            $this->addFlash('success', 'Offre supprimée.');
        }

        return $this->redirectToRoute('admin_offers');
    }
}
