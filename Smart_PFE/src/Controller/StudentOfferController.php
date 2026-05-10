<?php

namespace App\Controller;

use App\Enum\ProjectOfferStatus;
use App\Repository\CandidatureRepository;
use App\Repository\ProjectOfferRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Student: view offers of their establishment (read-only) and apply.
 */
#[Route('/student/offers')]
#[IsGranted('ROLE_STUDENT')]
class StudentOfferController extends AbstractController
{
    public function __construct(
        private ProjectOfferRepository $offerRepository,
        private CandidatureRepository $candidatureRepository,
    ) {
    }

    #[Route('', name: 'student_offers', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        if (!$establishment) {
            $this->addFlash('warning', 'You are not linked to an establishment.');
            return $this->redirectToRoute('student_dashboard');
        }

        $filters = [
            'q' => $request->query->get('q', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $offers = $this->offerRepository->findForStudent($establishment, $filters);

        $myCandidatureOfferIds = [];
        $statsOffers = ['total_open' => count($offers)];
        foreach ($this->candidatureRepository->findByStudent($user) as $c) {
            $myCandidatureOfferIds[$c->getOffer()->getId()] = true;
        }
        $statsCandidatures = $this->candidatureRepository->getStatsForStudent($user);

        return $this->render('student/offers/index.html.twig', [
            'offers' => $offers,
            'myCandidatureOfferIds' => $myCandidatureOfferIds,
            'filters' => $filters,
            'stats_offers' => $statsOffers,
            'stats_candidatures' => $statsCandidatures,
        ]);
    }

    #[Route('/api', name: 'student_offers_api', methods: ['GET'])]
    public function apiIndex(Request $request): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        if (!$establishment) {
            return $this->json(['error' => 'No establishment linked'], 403);
        }

        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $offers = $this->offerRepository->findForStudent($establishment, $filters);

        $myCandidatureOfferIds = [];
        foreach ($this->candidatureRepository->findByStudent($user) as $c) {
            $myCandidatureOfferIds[$c->getOffer()->getId()] = true;
        }

        $offersData = [];
        foreach ($offers as $offer) {
            $offersData[] = [
                'id' => $offer->getId(),
                'title' => $offer->getTitle(),
                'description' => $offer->getDescription(),
                'establishment' => $offer->getEstablishment()->getName(),
                'maxCandidates' => $offer->getMaxCandidates(),
                'deadline' => $offer->getDeadline() ? $offer->getDeadline()->format('d/m/Y') : null,
                'deadlineMonth' => $offer->getDeadline() ? $offer->getDeadline()->format('M') : 'N/A',
                'deadlineDay' => $offer->getDeadline() ? $offer->getDeadline()->format('d') : '--',
                'status' => $offer->getStatus()->value,
                'candidaturesCount' => $offer->getCandidatures()->count(),
                'alreadyApplied' => isset($myCandidatureOfferIds[$offer->getId()]),
            ];
        }

        $statsOffers = ['total_open' => count($offers)];
        $statsCandidatures = $this->candidatureRepository->getStatsForStudent($user);

        return $this->json([
            'offers' => $offersData,
            'stats_offers' => $statsOffers,
            'stats_candidatures' => $statsCandidatures,
        ]);
    }

    #[Route('/{id}', name: 'student_offer_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        if (!$establishment) {
            throw $this->createAccessDeniedException('No establishment linked.');
        }

        $offer = $this->offerRepository->find($id);
        if (!$offer || $offer->getEstablishment() !== $establishment) {
            throw $this->createNotFoundException('Offer not found.');
        }

        $acceptsCandidatures = $offer->getStatus() === ProjectOfferStatus::OPEN
            || $offer->getStatus() === ProjectOfferStatus::PUBLISHED;
        $alreadyApplied = $this->candidatureRepository->findOneByOfferAndStudent($offer, $user) !== null;

        return $this->render('student/offers/show.html.twig', [
            'offer' => $offer,
            'acceptsCandidatures' => $acceptsCandidatures,
            'alreadyApplied' => $alreadyApplied,
        ]);
    }

    #[Route('/statistics', name: 'student_offers_statistics', methods: ['GET'])]
    public function statistics(): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        
        if (!$establishment) {
            $this->addFlash('warning', 'You are not linked to an establishment.');
            return $this->redirectToRoute('student_dashboard');
        }
        
        // Get all offers and student's candidatures
        $offers = $this->offerRepository->findBy(['establishment' => $establishment]);
        $candidatures = $this->candidatureRepository->findByStudent($user);
        
        // Calculate statistics
        $stats = [
            'totalOffers' => count($offers),
            'openOffers' => 0,
            'closedOffers' => 0,
            'myCandidatures' => count($candidatures),
            'pendingCandidatures' => 0,
            'acceptedCandidatures' => 0,
            'rejectedCandidatures' => 0,
            'offersByMonth' => [],
            'candidaturesByMonth' => [],
        ];
        
        // Count offers by status
        foreach ($offers as $offer) {
            if ($offer->getStatus() && $offer->getStatus()->value === 'open') {
                $stats['openOffers']++;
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
        
        return $this->render('student/offers/statistics.html.twig', [
            'stats' => $stats,
        ]);
    }

    #[Route('/calendar', name: 'student_offers_calendar', methods: ['GET'])]
    public function calendar(): Response
    {
        return $this->render('student/offers/calendar.html.twig');
    }

    #[Route('/calendar/load-events', name: 'student_offers_calendar_events', methods: ['POST', 'GET'])]
    public function loadCalendarEvents(Request $request): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        
        if (!$establishment) {
            return $this->json([]);
        }
        
        // Get all offers and student's candidatures
        $offers = $this->offerRepository->findBy(['establishment' => $establishment]);
        $candidatures = $this->candidatureRepository->findByStudent($user);
        
        $events = [];
        
        // Add offers as events (deadline dates)
        foreach ($offers as $offer) {
            if ($offer->getDeadline()) {
                $color = '#667eea'; // Purple for available offers
                if ($offer->getStatus() && $offer->getStatus()->value === 'closed') {
                    $color = '#6c757d'; // Gray for closed
                }
                
                // Check if already applied
                $alreadyApplied = false;
                foreach ($candidatures as $candidature) {
                    if ($candidature->getOffer()->getId() === $offer->getId()) {
                        $alreadyApplied = true;
                        break;
                    }
                }
                
                if ($alreadyApplied) {
                    $color = '#43e97b'; // Green for applied
                }
                
                $events[] = [
                    'id' => 'offer-' . $offer->getId(),
                    'title' => '📋 ' . $offer->getTitle() . ' (Deadline)',
                    'start' => $offer->getDeadline()->format('Y-m-d'),
                    'color' => $color,
                    'allDay' => true,
                    'url' => $this->generateUrl('student_offer_show', ['id' => $offer->getId()]),
                ];
            }
        }
        
        // Add my candidatures as events (submission dates)
        foreach ($candidatures as $candidature) {
            $color = '#fa709a'; // Pink for pending
            if ($candidature->getStatus()) {
                switch ($candidature->getStatus()->value) {
                    case 'accepted':
                        $color = '#43e97b'; // Green
                        break;
                    case 'rejected':
                        $color = '#dc3545'; // Red
                        break;
                }
            }
            
            $events[] = [
                'id' => 'candidature-' . $candidature->getId(),
                'title' => '📝 My Application: ' . $candidature->getOffer()->getTitle(),
                'start' => $candidature->getCreatedAt()->format('Y-m-d'),
                'color' => $color,
                'allDay' => true,
                'url' => $this->generateUrl('student_offer_show', ['id' => $candidature->getOffer()->getId()]),
            ];
        }
        
        return $this->json($events);
    }
}
