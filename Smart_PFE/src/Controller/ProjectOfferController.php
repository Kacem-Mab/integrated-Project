<?php

namespace App\Controller;

use App\Entity\Establishment;
use App\Entity\ProjectOffer;
use App\Form\ProjectOfferType;
use App\Repository\CandidatureRepository;
use App\Repository\ProjectOfferRepository;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/establishment/offers')]
#[IsGranted('ROLE_ESTABLISHMENT')]
class ProjectOfferController extends AbstractController
{
    public function __construct(
        private ProjectOfferRepository $offerRepository,
        private CandidatureRepository $candidatureRepository,
        private EntityManagerInterface $entityManager,
        private EmailNotificationService $emailService,
    ) {
    }

    private static function offerFilters(Request $request): array
    {
        return [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
    }

    private function getEstablishment(): Establishment
    {
        $establishment = $this->getUser()?->getEstablishment();
        if (!$establishment) {
            throw $this->createAccessDeniedException('No establishment linked to your account.');
        }
        return $establishment;
    }

    private function ensureOfferBelongsToEstablishment(ProjectOffer $offer): void
    {
        if ($offer->getEstablishment() !== $this->getEstablishment()) {
            throw $this->createAccessDeniedException('You can only manage offers of your establishment.');
        }
    }

    #[Route('', name: 'establishment_offers', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $establishment = $this->getEstablishment();
        $filters = self::offerFilters($request);
        $offers = $this->offerRepository->findForEstablishment($establishment, $filters);
        $stats = $this->offerRepository->getStatsForEstablishment($establishment);

        return $this->render('establishment/offers/index.html.twig', [
            'offers' => $offers,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    #[Route('/api', name: 'establishment_offers_api', methods: ['GET'])]
    public function apiIndex(Request $request): Response
    {
        $establishment = $this->getEstablishment();
        $filters = self::offerFilters($request);
        $offers = $this->offerRepository->findForEstablishment($establishment, $filters);
        $stats = $this->offerRepository->getStatsForEstablishment($establishment);

        $offersData = [];
        foreach ($offers as $offer) {
            $offersData[] = [
                'id' => $offer->getId(),
                'title' => $offer->getTitle(),
                'maxCandidates' => $offer->getMaxCandidates(),
                'deadline' => $offer->getDeadline() ? $offer->getDeadline()->format('d/m/Y') : null,
                'deadlineMonth' => $offer->getDeadline() ? $offer->getDeadline()->format('M') : 'N/A',
                'deadlineDay' => $offer->getDeadline() ? $offer->getDeadline()->format('d') : '--',
                'status' => $offer->getStatus()->value,
                'candidaturesCount' => $offer->getCandidatures()->count(),
                'createdAt' => $offer->getCreatedAt()->format('d/m/Y'),
                'csrfToken' => $this->container->get('security.csrf.token_manager')->getToken('delete' . $offer->getId())->getValue(),
            ];
        }

        return $this->json([
            'offers' => $offersData,
            'stats' => $stats,
        ]);
    }

    #[Route('/create', name: 'establishment_offer_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $establishment = $this->getEstablishment();
        $offer = new ProjectOffer();
        $offer->setEstablishment($establishment);

        $form = $this->createForm(ProjectOfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($offer);
            $this->entityManager->flush();
            
            // Send email notifications to all students
            $this->emailService->sendNewOfferNotification($offer);
            
            $this->addFlash('success', 'Offer created successfully.');
            return $this->redirectToRoute('establishment_offers');
        }

        return $this->render('establishment/offers/form.html.twig', [
            'form' => $form->createView(),
            'offer' => $offer,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}', name: 'establishment_offer_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, ProjectOffer $offer): Response
    {
        $this->ensureOfferBelongsToEstablishment($offer);
        $cFilters = [
            'q' => $request->query->get('cq', ''),
            'status' => $request->query->get('cstatus', ''),
            'sort' => $request->query->get('csort', 'score'), // Default sort by matching score
            'order' => $request->query->get('corder', 'DESC'),
        ];
        
        // Use the new method that loads matching scores and sorts by score
        $candidatures = $this->candidatureRepository->findForOfferWithMatchingScores($offer, $cFilters);

        return $this->render('establishment/offers/show.html.twig', [
            'offer' => $offer,
            'candidatures' => $candidatures,
            'candidature_filters' => $cFilters,
        ]);
    }

    #[Route('/{id}/compare', name: 'establishment_offer_compare', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function compareCandidatures(Request $request, ProjectOffer $offer): Response
    {
        $this->ensureOfferBelongsToEstablishment($offer);
        
        // Get candidature IDs from query params
        $candidatureIds = $request->query->all('ids');
        
        if (empty($candidatureIds) || count($candidatureIds) < 2 || count($candidatureIds) > 3) {
            $this->addFlash('error', 'Please select 2 or 3 candidatures to compare.');
            return $this->redirectToRoute('establishment_offer_show', ['id' => $offer->getId()]);
        }
        
        // Fetch candidatures with matching scores
        $candidatures = $this->candidatureRepository->createQueryBuilder('c')
            ->leftJoin('c.matchingScore', 'ms')
            ->addSelect('ms')
            ->leftJoin('c.student', 's')
            ->addSelect('s')
            ->where('c.id IN (:ids)')
            ->andWhere('c.offer = :offer')
            ->setParameter('ids', $candidatureIds)
            ->setParameter('offer', $offer)
            ->getQuery()
            ->getResult();
        
        if (count($candidatures) !== count($candidatureIds)) {
            $this->addFlash('error', 'Some candidatures could not be found.');
            return $this->redirectToRoute('establishment_offer_show', ['id' => $offer->getId()]);
        }
        
        return $this->render('establishment/candidatures/compare.html.twig', [
            'offer' => $offer,
            'candidatures' => $candidatures,
        ]);
    }

    #[Route('/{id}/edit', name: 'establishment_offer_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, ProjectOffer $offer): Response
    {
        $this->ensureOfferBelongsToEstablishment($offer);

        $form = $this->createForm(ProjectOfferType::class, $offer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Offer updated successfully.');
            return $this->redirectToRoute('establishment_offers');
        }

        return $this->render('establishment/offers/form.html.twig', [
            'form' => $form->createView(),
            'offer' => $offer,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}', name: 'establishment_offer_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, ProjectOffer $offer): Response
    {
        $this->ensureOfferBelongsToEstablishment($offer);

        if ($this->isCsrfTokenValid('delete' . $offer->getId(), (string) $request->request->get('_token'))) {
            $this->entityManager->remove($offer);
            $this->entityManager->flush();
            
            // Check if it's an AJAX request
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => true, 'message' => 'Offer deleted successfully.']);
            }
            
            $this->addFlash('success', 'Offer deleted successfully.');
        }

        return $this->redirectToRoute('establishment_offers');
    }

    #[Route('/statistics', name: 'establishment_offers_statistics', methods: ['GET'])]
    public function statistics(): Response
    {
        $establishment = $this->getEstablishment();
        
        // Get all offers and candidatures
        $offers = $this->offerRepository->findBy(['establishment' => $establishment]);
        $candidatures = $this->candidatureRepository->findByEstablishment($establishment);
        
        // Calculate statistics
        $stats = [
            'totalOffers' => count($offers),
            'activeOffers' => 0,
            'closedOffers' => 0,
            'totalCandidatures' => count($candidatures),
            'pendingCandidatures' => 0,
            'acceptedCandidatures' => 0,
            'rejectedCandidatures' => 0,
            'offersByMonth' => [],
            'candidaturesByMonth' => [],
            'topOffers' => [],
        ];
        
        // Count offers by status
        foreach ($offers as $offer) {
            if ($offer->getStatus() && $offer->getStatus()->value === 'open') {
                $stats['activeOffers']++;
            } else {
                $stats['closedOffers']++;
            }
            
            // Count by month
            $monthKey = $offer->getCreatedAt()->format('Y-m');
            $stats['offersByMonth'][$monthKey] = ($stats['offersByMonth'][$monthKey] ?? 0) + 1;
        }
        
        // Count candidatures by status
        foreach ($candidatures as $candidature) {
            if ($candidature->getStatus()) {
                $status = $candidature->getStatus()->value;
                if ($status === 'pending') {
                    $stats['pendingCandidatures']++;
                } elseif ($status === 'accepted') {
                    $stats['acceptedCandidatures']++;
                } elseif ($status === 'rejected') {
                    $stats['rejectedCandidatures']++;
                }
            }
            
            // Count by month
            $monthKey = $candidature->getCreatedAt()->format('Y-m');
            $stats['candidaturesByMonth'][$monthKey] = ($stats['candidaturesByMonth'][$monthKey] ?? 0) + 1;
        }
        
        // Fill missing months (last 6 months)
        $startDate = new \DateTime('-6 months');
        $startDate->modify('first day of this month');
        $now = new \DateTime();
        
        $filledOffersByMonth = [];
        $filledCandidaturesByMonth = [];
        
        $currentDate = clone $startDate;
        while ($currentDate <= $now) {
            $key = $currentDate->format('Y-m');
            $filledOffersByMonth[$key] = $stats['offersByMonth'][$key] ?? 0;
            $filledCandidaturesByMonth[$key] = $stats['candidaturesByMonth'][$key] ?? 0;
            $currentDate->modify('+1 month');
        }
        
        $stats['offersByMonth'] = $filledOffersByMonth;
        $stats['candidaturesByMonth'] = $filledCandidaturesByMonth;
        
        // Get top offers
        $stats['topOffers'] = $this->offerRepository->getTopOffersByEstablishment($establishment, 5);
        
        return $this->render('establishment/offers/statistics.html.twig', [
            'stats' => $stats,
        ]);
    }

    #[Route('/calendar', name: 'establishment_offers_calendar', methods: ['GET'])]
    public function calendar(): Response
    {
        return $this->render('establishment/offers/calendar.html.twig');
    }

    #[Route('/calendar/load-events', name: 'establishment_offers_calendar_events', methods: ['POST', 'GET'])]
    public function loadCalendarEvents(Request $request): Response
    {
        $establishment = $this->getEstablishment();
        
        // Get all offers and candidatures
        $offers = $this->offerRepository->findBy(['establishment' => $establishment]);
        $candidatures = $this->candidatureRepository->findByEstablishment($establishment);
        
        $events = [];
        
        // Add offers as events (deadline dates)
        foreach ($offers as $offer) {
            if ($offer->getDeadline()) {
                $color = '#a12c2f'; // Red for deadlines
                if ($offer->getStatus() && $offer->getStatus()->value === 'closed') {
                    $color = '#6c757d'; // Gray for closed
                }
                
                $events[] = [
                    'id' => 'offer-' . $offer->getId(),
                    'title' => '📋 ' . $offer->getTitle() . ' (Deadline)',
                    'start' => $offer->getDeadline()->format('Y-m-d'),
                    'color' => $color,
                    'allDay' => true,
                    'url' => $this->generateUrl('establishment_offer_show', ['id' => $offer->getId()]),
                ];
            }
        }
        
        // Add candidatures as events (submission dates)
        foreach ($candidatures as $candidature) {
            $color = '#f5a425'; // Yellow for pending
            if ($candidature->getStatus()) {
                switch ($candidature->getStatus()->value) {
                    case 'accepted':
                        $color = '#28a745'; // Green
                        break;
                    case 'rejected':
                        $color = '#dc3545'; // Red
                        break;
                }
            }
            
            $events[] = [
                'id' => 'candidature-' . $candidature->getId(),
                'title' => '📝 Candidature: ' . $candidature->getStudent()->getName(),
                'start' => $candidature->getCreatedAt()->format('Y-m-d'),
                'color' => $color,
                'allDay' => true,
                'url' => $this->generateUrl('establishment_offer_show', ['id' => $candidature->getOffer()->getId()]),
            ];
        }
        
        return $this->json($events);
    }
}
