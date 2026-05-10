<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Establishment;
use App\Entity\ProjectOffer;
use App\Entity\Candidature;
use App\Repository\CandidatureRepository;
use App\Repository\ProjectOfferRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/dashboard')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CandidatureRepository $candidatureRepository,
        private ProjectOfferRepository $offerRepository,
    ) {
    }

    #[Route('', name: 'admin_dashboard')]
    public function index(): Response
    {
        // Statistiques générales
        $stats = $this->getGeneralStats();
        
        // Données pour les graphiques
        $chartData = $this->getChartData();
        
        // Candidatures récentes
        $recentCandidatures = $this->candidatureRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            10
        );

        return $this->render('admin/dashboard/index.html.twig', [
            'stats' => $stats,
            'chartData' => $chartData,
            'recentCandidatures' => $recentCandidatures,
        ]);
    }

    #[Route('/candidatures', name: 'admin_candidatures')]
    public function candidatures(Request $request): Response
    {
        $filters = [
            'status' => $request->query->get('status'),
            'establishment' => $request->query->get('establishment'),
            'minScore' => $request->query->get('minScore'),
            'dateFrom' => $request->query->get('dateFrom'),
            'dateTo' => $request->query->get('dateTo'),
        ];

        $candidatures = $this->candidatureRepository->findByFilters($filters);
        $establishments = $this->entityManager->getRepository(Establishment::class)->findAll();

        return $this->render('admin/dashboard/candidatures.html.twig', [
            'candidatures' => $candidatures,
            'establishments' => $establishments,
            'filters' => $filters,
        ]);
    }

    #[Route('/candidatures/export', name: 'admin_candidatures_export')]
    public function exportCandidatures(Request $request): Response
    {
        $filters = [
            'status' => $request->query->get('status'),
            'establishment' => $request->query->get('establishment'),
            'minScore' => $request->query->get('minScore'),
        ];

        $candidatures = $this->candidatureRepository->findByFilters($filters);

        $response = new StreamedResponse(function() use ($candidatures) {
            $handle = fopen('php://output', 'w');
            
            // Header
            fputcsv($handle, [
                'ID',
                'Étudiant',
                'Email',
                'Offre',
                'Établissement',
                'Statut',
                'Score AI',
                'Date de candidature',
                'CV',
                'Portfolio'
            ]);

            // Data
            foreach ($candidatures as $candidature) {
                fputcsv($handle, [
                    $candidature->getId(),
                    $candidature->getStudent()->getName(),
                    $candidature->getStudent()->getEmail(),
                    $candidature->getOffer()->getTitle(),
                    $candidature->getOffer()->getEstablishment()->getName(),
                    $candidature->getStatus()->value,
                    $candidature->getAiMatchingScore(),
                    $candidature->getCreatedAt()->format('d/m/Y H:i'),
                    $candidature->getCvPath() ? 'Oui' : 'Non',
                    $candidature->getPortfolioUrl() ? 'Oui' : 'Non',
                ]);
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="candidatures_' . date('Y-m-d') . '.csv"');

        return $response;
    }

    #[Route('/candidatures/bulk-action', name: 'admin_candidatures_bulk_action', methods: ['POST'])]
    public function bulkAction(Request $request): Response
    {
        $action = $request->request->get('action');
        $candidatureIds = $request->request->all('candidatures');

        if (empty($candidatureIds)) {
            $this->addFlash('error', 'Aucune candidature sélectionnée.');
            return $this->redirectToRoute('admin_candidatures');
        }

        $candidatures = $this->candidatureRepository->findBy(['id' => $candidatureIds]);
        $count = 0;

        foreach ($candidatures as $candidature) {
            switch ($action) {
                case 'accept':
                    $candidature->setStatus(\App\Enum\CandidatureStatus::ACCEPTED);
                    $count++;
                    break;
                case 'reject':
                    $candidature->setStatus(\App\Enum\CandidatureStatus::REJECTED);
                    $count++;
                    break;
                case 'pending':
                    $candidature->setStatus(\App\Enum\CandidatureStatus::PENDING);
                    $count++;
                    break;
            }
        }

        $this->entityManager->flush();

        $this->addFlash('success', "$count candidature(s) mise(s) à jour avec succès.");
        return $this->redirectToRoute('admin_candidatures');
    }

    #[Route('/analytics', name: 'admin_analytics_advanced')]
    public function analytics(): Response
    {
        // Données pour les graphiques analytics
        $analyticsData = $this->getAnalyticsData();

        return $this->render('admin/dashboard/analytics.html.twig', [
            'analyticsData' => $analyticsData,
        ]);
    }

    private function getAnalyticsData(): array
    {
        // Offres par mois (12 derniers mois)
        $offersByMonth = $this->offerRepository->countByMonth(12);
        
        // Candidatures par mois (12 derniers mois)
        $candidaturesByMonth = $this->candidatureRepository->countByMonth(12);
        
        // Taux de conversion par mois (candidatures acceptées / total)
        $conversionByMonth = $this->candidatureRepository->getConversionRateByMonth(12);
        
        // Distribution des scores AI
        $scoreDistribution = $this->candidatureRepository->getScoreDistribution();
        
        // Offres par type
        $offersByType = $this->offerRepository->countByType();
        
        // Offres par statut
        $offersByStatus = $this->offerRepository->countByStatus();
        
        // Temps moyen de réponse (jours entre candidature et décision)
        $avgResponseTime = $this->candidatureRepository->getAverageResponseTime();
        
        // Top compétences demandées
        $topSkills = $this->offerRepository->getTopSkills(10);
        
        // Candidatures par jour de la semaine
        $candidaturesByDayOfWeek = $this->candidatureRepository->countByDayOfWeek();
        
        // Évolution du taux d'acceptation
        $acceptanceRateTrend = $this->candidatureRepository->getAcceptanceRateTrend(6);
        
        // Users analytics
        $userRepository = $this->entityManager->getRepository(\App\Entity\User::class);
        $usersByMonth = $userRepository->countByMonth(12);
        $usersByRole = $userRepository->countByRole();
        $usersByStatus = $userRepository->countByStatus();
        $userGrowthRate = $userRepository->getUserGrowthRate(6);

        return [
            'offersByMonth' => $offersByMonth,
            'candidaturesByMonth' => $candidaturesByMonth,
            'conversionByMonth' => $conversionByMonth,
            'scoreDistribution' => $scoreDistribution,
            'offersByType' => $offersByType,
            'offersByStatus' => $offersByStatus,
            'avgResponseTime' => $avgResponseTime,
            'topSkills' => $topSkills,
            'candidaturesByDayOfWeek' => $candidaturesByDayOfWeek,
            'acceptanceRateTrend' => $acceptanceRateTrend,
            'usersByMonth' => $usersByMonth,
            'usersByRole' => $usersByRole,
            'usersByStatus' => $usersByStatus,
            'userGrowthRate' => $userGrowthRate,
        ];
    }

    private function getGeneralStats(): array
    {
        $now = new \DateTime();
        $lastMonth = (clone $now)->modify('-30 days');
        $lastWeek = (clone $now)->modify('-7 days');

        return [
            'total_users' => $this->entityManager->getRepository(User::class)->count([]),
            'total_establishments' => $this->entityManager->getRepository(Establishment::class)->count([]),
            'total_offers' => $this->offerRepository->count([]),
            'total_candidatures' => $this->candidatureRepository->count([]),
            'pending_candidatures' => $this->candidatureRepository->count(['status' => 'pending']),
            'accepted_candidatures' => $this->candidatureRepository->count(['status' => 'accepted']),
            'rejected_candidatures' => $this->candidatureRepository->count(['status' => 'rejected']),
            'new_candidatures_week' => $this->candidatureRepository->countSince($lastWeek),
            'new_candidatures_month' => $this->candidatureRepository->countSince($lastMonth),
            'new_offers_week' => $this->offerRepository->countSince($lastWeek),
            'acceptance_rate' => $this->calculateAcceptanceRate(),
        ];
    }

    private function getChartData(): array
    {
        // Données pour le graphique des candidatures par mois (6 derniers mois)
        $candidaturesByMonth = $this->candidatureRepository->countByMonth(6);
        
        // Données pour le graphique des statuts
        $candidaturesByStatus = [
            'pending' => $this->candidatureRepository->count(['status' => 'pending']),
            'accepted' => $this->candidatureRepository->count(['status' => 'accepted']),
            'rejected' => $this->candidatureRepository->count(['status' => 'rejected']),
        ];

        // Top 5 établissements par nombre de candidatures
        $topEstablishments = $this->candidatureRepository->getTopEstablishments(5);

        return [
            'candidaturesByMonth' => $candidaturesByMonth,
            'candidaturesByStatus' => $candidaturesByStatus,
            'topEstablishments' => $topEstablishments,
        ];
    }

    private function calculateAcceptanceRate(): float
    {
        $total = $this->candidatureRepository->count([]);
        if ($total === 0) {
            return 0;
        }
        
        $accepted = $this->candidatureRepository->count(['status' => 'accepted']);
        return round(($accepted / $total) * 100, 2);
    }
}
