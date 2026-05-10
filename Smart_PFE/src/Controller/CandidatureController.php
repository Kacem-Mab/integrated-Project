<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Entity\Establishment;
use App\Entity\MatchingScore;
use App\Entity\ProjectOffer;
use App\Enum\CandidatureStatus;
use App\Enum\ProjectOfferStatus;
use App\Form\CandidatureDecisionType;
use App\Form\CandidatureEditType;
use App\Form\CandidatureType;
use App\Repository\CandidatureRepository;
use App\Repository\MatchingScoreRepository;
use App\Repository\ProjectOfferRepository;
use App\Service\AIMatchingService;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

class CandidatureController extends AbstractController
{
    public function __construct(
        private CandidatureRepository $candidatureRepository,
        private ProjectOfferRepository $offerRepository,
        private EntityManagerInterface $entityManager,
        private SluggerInterface $slugger,
        private EmailNotificationService $emailNotificationService,
        private AIMatchingService $aiMatchingService,
        private MatchingScoreRepository $matchingScoreRepository,
    ) {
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
            throw $this->createAccessDeniedException('This offer does not belong to your establishment.');
        }
    }

    private function ensureCandidatureBelongsToStudent(Candidature $candidature): void
    {
        if ($candidature->getStudent() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only access your own candidatures.');
        }
    }

    /**
     * Student: list my candidatures.
     */
    #[Route('/student/candidatures', name: 'student_candidatures', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function indexStudent(Request $request): Response
    {
        $user = $this->getUser();
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $candidatures = $this->candidatureRepository->findForStudent($user, $filters);
        $stats = $this->candidatureRepository->getStatsForStudent($user);

        return $this->render('student/candidatures/index.html.twig', [
            'candidatures' => $candidatures,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    /**
     * Student: API endpoint for candidatures.
     */
    #[Route('/student/candidatures/api', name: 'student_candidatures_api', methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function apiIndexStudent(Request $request): Response
    {
        $user = $this->getUser();
        $filters = [
            'q' => $request->query->get('q', ''),
            'status' => $request->query->get('status', ''),
            'sort' => $request->query->get('sort', 'createdAt'),
            'order' => $request->query->get('order', 'DESC'),
        ];
        $candidatures = $this->candidatureRepository->findForStudent($user, $filters);
        $stats = $this->candidatureRepository->getStatsForStudent($user);

        $candidaturesData = [];
        foreach ($candidatures as $candidature) {
            $candidaturesData[] = [
                'id' => $candidature->getId(),
                'offer' => [
                    'id' => $candidature->getOffer()->getId(),
                    'title' => $candidature->getOffer()->getTitle(),
                    'establishment' => $candidature->getOffer()->getEstablishment()->getName(),
                ],
                'status' => $candidature->getStatus()->value,
                'createdAt' => $candidature->getCreatedAt()->format('d/m/Y'),
                'createdAtMonth' => $candidature->getCreatedAt()->format('M'),
                'createdAtDay' => $candidature->getCreatedAt()->format('d'),
                'motivationLetter' => $candidature->getMotivationLetter(),
                'csrfToken' => $this->container->get('security.csrf.token_manager')->getToken('delete' . $candidature->getId())->getValue(),
            ];
        }

        return $this->json([
            'candidatures' => $candidaturesData,
            'stats' => $stats,
        ]);
    }

    /**
     * Student: view one candidature (own only).
     */
    #[Route('/student/candidatures/{id}', name: 'student_candidature_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function showStudent(Candidature $candidature): Response
    {
        $this->ensureCandidatureBelongsToStudent($candidature);

        return $this->render('student/candidatures/show.html.twig', [
            'candidature' => $candidature,
        ]);
    }

    /**
     * Student: export candidature to PDF (own only).
     */
    #[Route('/student/candidatures/{id}/export-pdf', name: 'student_candidature_export_pdf', requirements: ['id' => '\d+'], methods: ['GET'])]
    #[IsGranted('ROLE_STUDENT')]
    public function exportPdf(Candidature $candidature): Response
    {
        $this->ensureCandidatureBelongsToStudent($candidature);

        // Render HTML template for PDF
        $html = $this->renderView('pdf/candidature.html.twig', [
            'candidature' => $candidature,
            'student' => $candidature->getStudent(),
            'offer' => $candidature->getOffer(),
            'matchingScore' => $candidature->getMatchingScore(),
            'generatedAt' => new \DateTime(),
        ]);

        // Return HTML response that can be printed as PDF
        $response = new Response($html);
        $response->headers->set('Content-Type', 'text/html');
        
        return $response;
    }

    /**
     * Student: edit candidature (own only, pending only).
     */
    #[Route('/student/candidatures/{id}/edit', name: 'student_candidature_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function editStudent(Request $request, Candidature $candidature): Response
    {
        $this->ensureCandidatureBelongsToStudent($candidature);
        if ($candidature->getStatus() !== CandidatureStatus::PENDING) {
            $this->addFlash('error', 'Seules les candidatures en attente peuvent être modifiées.');
            return $this->redirectToRoute('student_candidatures');
        }

        $form = $this->createForm(CandidatureEditType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cvFile')->getData();
            if ($cvFile) {
                $originalName = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeName = $this->slugger->slug($originalName);
                $fileName = $safeName . '-' . uniqid() . '.' . $cvFile->guessExtension();
                $cvFile->move($this->getParameter('kernel.project_dir') . '/public/uploads/cv', $fileName);
                $candidature->setCvPath('uploads/cv/' . $fileName);
            }
            $this->entityManager->flush();
            $this->addFlash('success', 'Candidature mise à jour.');
            return $this->redirectToRoute('student_candidatures');
        }

        return $this->render('student/candidatures/edit.html.twig', [
            'candidature' => $candidature,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Student: delete candidature (own only, pending only).
     */
    #[Route('/student/candidatures/{id}', name: 'student_candidature_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function deleteStudent(Request $request, Candidature $candidature): Response
    {
        $this->ensureCandidatureBelongsToStudent($candidature);
        if ($candidature->getStatus() !== CandidatureStatus::PENDING) {
            // Check if it's an AJAX request
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => false, 'message' => 'Only pending applications can be deleted.'], 400);
            }
            $this->addFlash('error', 'Seules les candidatures en attente peuvent être supprimées.');
            return $this->redirectToRoute('student_candidatures');
        }

        if ($this->isCsrfTokenValid('delete' . $candidature->getId(), (string) $request->request->get('_token'))) {
            $this->entityManager->remove($candidature);
            $this->entityManager->flush();
            
            // Check if it's an AJAX request
            if ($request->isXmlHttpRequest()) {
                return $this->json(['success' => true, 'message' => 'Application deleted successfully.']);
            }
            
            $this->addFlash('success', 'Candidature supprimée.');
        }

        return $this->redirectToRoute('student_candidatures');
    }

    /**
     * Student: show apply form and submit candidature.
     */
    #[Route('/student/offers/{id}/apply', name: 'student_offer_apply', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function apply(Request $request, ProjectOffer $offer): Response
    {
        $user = $this->getUser();
        $establishment = $user->getEstablishment();
        if (!$establishment || $offer->getEstablishment() !== $establishment) {
            throw $this->createAccessDeniedException('You can only apply to offers from your establishment.');
        }

        $status = $offer->getStatus();
        $acceptsCandidatures = $status === ProjectOfferStatus::OPEN || $status === ProjectOfferStatus::PUBLISHED;
        if (!$acceptsCandidatures) {
            $this->addFlash('error', 'This offer no longer accepts applications.');
            return $this->redirectToRoute('student_offers');
        }

        $existing = $this->candidatureRepository->findOneByOfferAndStudent($offer, $user);
        if ($existing) {
            $this->addFlash('warning', 'You have already applied to this offer.');
            return $this->redirectToRoute('student_offers');
        }

        $candidature = new Candidature();
        $candidature->setOffer($offer);
        $candidature->setStudent($user);

        $form = $this->createForm(CandidatureType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $cvFile = $form->get('cvFile')->getData();
            if ($cvFile) {
                $originalName = pathinfo($cvFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeName = $this->slugger->slug($originalName);
                $fileName = $safeName . '-' . uniqid() . '.' . $cvFile->guessExtension();
                $cvFile->move($this->getParameter('kernel.project_dir') . '/public/uploads/cv', $fileName);
                $candidature->setCvPath('uploads/cv/' . $fileName);
            }
            $this->entityManager->persist($candidature);
            $this->entityManager->flush();
            
            // Calculate AI matching score
            try {
                $matchingData = $this->aiMatchingService->calculateMatchingScore($candidature);
                
                $matchingScore = new MatchingScore();
                $matchingScore->setCandidature($candidature);
                $matchingScore->setScore($matchingData['score']);
                $matchingScore->setSkillsScore($matchingData['skills_score'] ?? 0);
                $matchingScore->setDescriptionScore($matchingData['description_score'] ?? 0);
                $matchingScore->setKeywordsScore($matchingData['keywords_score'] ?? 0);
                $matchingScore->setMatchedSkills($matchingData['matched_skills'] ?? []);
                $matchingScore->setMissingSkills($matchingData['missing_skills'] ?? []);
                $matchingScore->setRecommendations($matchingData['recommendations'] ?? '');
                $matchingScore->setMatchLevel($matchingData['match_level']);
                
                $this->entityManager->persist($matchingScore);
                $this->entityManager->flush();
            } catch (\Exception $e) {
                // Log error but don't block the application
                // The matching score is optional
            }
            
            // Send confirmation email to student
            $this->emailNotificationService->sendApplicationConfirmation($candidature);
            
            // Send alert to establishment
            $this->emailNotificationService->sendNewApplicationAlert($candidature);
            
            $this->addFlash('success', 'Your application has been submitted.');
            return $this->redirectToRoute('student_candidatures');
        }

        return $this->render('student/candidatures/apply.html.twig', [
            'offer' => $offer,
            'form' => $form->createView(),
        ]);
    }

    /**
     * Establishment: accept or reject a candidature (with optional feedback).
     */
    #[Route('/establishment/candidatures/{id}/decision', name: 'establishment_candidature_decision', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_ESTABLISHMENT')]
    public function updateStatus(Request $request, Candidature $candidature): Response
    {
        $this->ensureOfferBelongsToEstablishment($candidature->getOffer());

        if ($candidature->getStatus() !== CandidatureStatus::PENDING) {
            $this->addFlash('warning', 'This application has already been processed.');
            return $this->redirectToRoute('establishment_offer_show', ['id' => $candidature->getOffer()->getId()]);
        }

        $form = $this->createForm(CandidatureDecisionType::class, $candidature);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($candidature->getStatus() === CandidatureStatus::ACCEPTED) {
                $offer = $candidature->getOffer();
                foreach ($offer->getCandidatures() as $c) {
                    if ($c->getId() !== $candidature->getId() && $c->getStatus() === CandidatureStatus::PENDING) {
                        $c->setStatus(CandidatureStatus::REJECTED);
                        // Send rejection notification to other students
                        $this->emailNotificationService->sendStatusChangeNotification($c);
                    }
                }
                $offer->setStatus(ProjectOfferStatus::ASSIGNED);
            }

            $this->entityManager->flush();
            
            // Send status change notification to the student
            $this->emailNotificationService->sendStatusChangeNotification($candidature);
            
            $this->addFlash('success', $candidature->getStatus() === CandidatureStatus::ACCEPTED
                ? 'Application accepted.'
                : 'Application rejected.');
            return $this->redirectToRoute('establishment_offer_show', ['id' => $candidature->getOffer()->getId()]);
        }

        // Load notes for this candidature
        $notes = $this->entityManager->getRepository(\App\Entity\CandidatureNote::class)
            ->findByCandidature($candidature);
        
        // Create form for adding new note
        $newNote = new \App\Entity\CandidatureNote();
        $newNote->setCandidature($candidature);
        $newNote->setAuthor($this->getUser());
        $noteForm = $this->createForm(\App\Form\CandidatureNoteType::class, $newNote);

        return $this->render('establishment/candidatures/decision.html.twig', [
            'candidature' => $candidature,
            'form' => $form->createView(),
            'notes' => $notes,
            'noteForm' => $noteForm->createView(),
        ]);
    }
}
