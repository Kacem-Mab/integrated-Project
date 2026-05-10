<?php

namespace App\Controller;

use App\Entity\Meeting;
use App\Entity\MeetingReport;
use App\Enum\MeetingReportStatus;
use App\Repository\MeetingReportRepository;
use App\Service\MeetingReportAIService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/meeting-reports')]
class MeetingReportController extends AbstractController
{
    #[Route('/', name: 'meeting_report_index', methods: ['GET'])]
    public function index(Request $request, MeetingReportRepository $reportRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $sortBy = $request->query->get('sort', 'createdAt');
        $sortOrder = $request->query->get('order', 'DESC');
        
        $qb = $reportRepository->createQueryBuilder('mr')
            ->leftJoin('mr.meeting', 'm')
            ->leftJoin('m.project', 'p')
            ->leftJoin('mr.createdBy', 'u')
            ->addSelect('m', 'p', 'u');
        
        if ($search) {
            $qb->andWhere('p.title LIKE :search OR mr.discussionPoints LIKE :search OR mr.decisions LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        if ($status) {
            $qb->andWhere('mr.status = :status')
               ->setParameter('status', MeetingReportStatus::from($status));
        }
        
        // Tous les utilisateurs connectés peuvent voir les reports
        // Les admins voient tout, les autres voient leurs projets
        $user = $this->getUser();
        if ($user && !$this->isGranted('ROLE_ADMIN')) {
            // Filtrer uniquement pour les non-admins
            $qb->leftJoin('App\Entity\ProjectMember', 'pm2', 'WITH', 'pm2.project = p')
               ->andWhere('p.supervisor = :user OR pm2.user = :user OR mr.createdBy = :user')
               ->setParameter('user', $user);
        }
        
        $qb->orderBy('mr.' . $sortBy, $sortOrder);
        
        $totalQuery = clone $qb;
        $total = count($totalQuery->getQuery()->getResult());
        
        $reports = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        $totalPages = ceil($total / $limit);
        
        // Statistics
        $stats = [
            'total' => $reportRepository->count([]),
            'draft' => $reportRepository->count(['status' => MeetingReportStatus::DRAFT]),
            'submitted' => $reportRepository->count(['status' => MeetingReportStatus::SUBMITTED]),
            'approved' => $reportRepository->count(['status' => MeetingReportStatus::APPROVED]),
        ];
        
        return $this->render('meeting_report/index.html.twig', [
            'reports' => $reports,
            'stats' => $stats,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
            'reportStatuses' => MeetingReportStatus::cases(),
        ]);
    }

    #[Route('/create/{meetingId}', name: 'meeting_report_create', methods: ['GET', 'POST'])]
    public function create(Request $request, int $meetingId, EntityManagerInterface $em): Response
    {
        $meeting = $em->getRepository(Meeting::class)->find($meetingId);
        
        if (!$meeting) {
            $this->addFlash('error', 'Meeting not found');
            return $this->redirectToRoute('meeting_index');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            // PHP validation
            $discussionPoints = $request->request->get('discussion_points');
            $decisions = $request->request->get('decisions');
            $actionItems = $request->request->get('action_items');
            $nextSteps = $request->request->get('next_steps');
            
            // Discussion points validation
            if (empty($discussionPoints)) {
                $errors['discussionPoints'] = 'Discussion points are required';
            } else {
                $discussionLen = mb_strlen(trim($discussionPoints));
                if ($discussionLen < 10) {
                    $errors['discussionPoints'] = 'Discussion points must be at least 10 characters';
                } elseif ($discussionLen > 5000) {
                    $errors['discussionPoints'] = 'Discussion points must be at most 5000 characters';
                }
            }
            
            // Decisions validation
            if (empty($decisions)) {
                $errors['decisions'] = 'Decisions are required';
            } else {
                $decisionsLen = mb_strlen(trim($decisions));
                if ($decisionsLen < 10) {
                    $errors['decisions'] = 'Decisions must be at least 10 characters';
                } elseif ($decisionsLen > 5000) {
                    $errors['decisions'] = 'Decisions must be at most 5000 characters';
                }
            }
            
            // Action items validation
            if (empty($actionItems)) {
                $errors['actionItems'] = 'Action items are required';
            } else {
                $actionLen = mb_strlen(trim($actionItems));
                if ($actionLen < 10) {
                    $errors['actionItems'] = 'Action items must be at least 10 characters';
                } elseif ($actionLen > 5000) {
                    $errors['actionItems'] = 'Action items must be at most 5000 characters';
                }
            }
            
            // Next steps validation (optional)
            if (!empty($nextSteps)) {
                $nextStepsLen = mb_strlen($nextSteps);
                if ($nextStepsLen > 5000) {
                    $errors['nextSteps'] = 'Next steps must be at most 5000 characters';
                }
            }
            
            // If no errors, create the report
            if (empty($errors)) {
                $report = new MeetingReport();
                $report->setMeeting($meeting);
                $report->setDiscussionPoints(trim($discussionPoints));
                $report->setDecisions(trim($decisions));
                $report->setActionItems(trim($actionItems));
                $report->setNextSteps($nextSteps);
                $report->setCreatedBy($this->getUser());
                $report->setStatus(MeetingReportStatus::DRAFT);
                
                $em->persist($report);
                $em->flush();
                
                $this->addFlash('success', 'Meeting report created successfully');
                return $this->redirectToRoute('meeting_report_show', ['id' => $report->getId()]);
            }
        }
        
        return $this->render('meeting_report/create.html.twig', [
            'meeting' => $meeting,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}', name: 'meeting_report_show', methods: ['GET'])]
    public function show(MeetingReport $report): Response
    {
        return $this->render('meeting_report/show.html.twig', [
            'report' => $report,
        ]);
    }

    #[Route('/{id}/edit', name: 'meeting_report_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MeetingReport $report, EntityManagerInterface $em): Response
    {
        $errors = [];
        
        if ($request->isMethod('POST')) {
            // PHP validation
            $discussionPoints = $request->request->get('discussion_points');
            $decisions = $request->request->get('decisions');
            $actionItems = $request->request->get('action_items');
            $nextSteps = $request->request->get('next_steps');
            
            // Discussion points validation
            if (empty($discussionPoints)) {
                $errors['discussionPoints'] = 'Discussion points are required';
            } else {
                $discussionLen = mb_strlen(trim($discussionPoints));
                if ($discussionLen < 10) {
                    $errors['discussionPoints'] = 'Discussion points must be at least 10 characters';
                } elseif ($discussionLen > 5000) {
                    $errors['discussionPoints'] = 'Discussion points must be at most 5000 characters';
                }
            }
            
            // Decisions validation
            if (empty($decisions)) {
                $errors['decisions'] = 'Decisions are required';
            } else {
                $decisionsLen = mb_strlen(trim($decisions));
                if ($decisionsLen < 10) {
                    $errors['decisions'] = 'Decisions must be at least 10 characters';
                } elseif ($decisionsLen > 5000) {
                    $errors['decisions'] = 'Decisions must be at most 5000 characters';
                }
            }
            
            // Action items validation
            if (empty($actionItems)) {
                $errors['actionItems'] = 'Action items are required';
            } else {
                $actionLen = mb_strlen(trim($actionItems));
                if ($actionLen < 10) {
                    $errors['actionItems'] = 'Action items must be at least 10 characters';
                } elseif ($actionLen > 5000) {
                    $errors['actionItems'] = 'Action items must be at most 5000 characters';
                }
            }
            
            // Next steps validation (optional)
            if (!empty($nextSteps)) {
                $nextStepsLen = mb_strlen($nextSteps);
                if ($nextStepsLen > 5000) {
                    $errors['nextSteps'] = 'Next steps must be at most 5000 characters';
                }
            }
            
            // If no errors, update the report
            if (empty($errors)) {
                $report->setDiscussionPoints(trim($discussionPoints));
                $report->setDecisions(trim($decisions));
                $report->setActionItems(trim($actionItems));
                $report->setNextSteps($nextSteps);
                
                $em->flush();
                
                $this->addFlash('success', 'Meeting report updated successfully');
                return $this->redirectToRoute('meeting_report_show', ['id' => $report->getId()]);
            }
        }
        
        return $this->render('meeting_report/edit.html.twig', [
            'report' => $report,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}/delete', name: 'meeting_report_delete', methods: ['POST'])]
    public function delete(MeetingReport $report, EntityManagerInterface $em): Response
    {
        $meetingId = $report->getMeeting()->getId();
        
        $em->remove($report);
        $em->flush();
        
        $this->addFlash('success', 'Report deleted successfully');
        return $this->redirectToRoute('meeting_show', ['id' => $meetingId]);
    }

    #[Route('/{id}/export-pdf', name: 'meeting_report_export_pdf', methods: ['GET'])]
    public function exportPdf(MeetingReport $report): Response
    {
        $html = $this->renderView('meeting_report/pdf.html.twig', [
            'report' => $report,
        ]);
        
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="meeting-report-' . $report->getId() . '.pdf"',
        ]);
    }

    /**
     * 🤖 Génère automatiquement un meeting report avec l'IA
     */
    #[Route('/generate-with-ai', name: 'meeting_report_generate_ai', methods: ['POST'])]
    public function generateWithAI(
        Request $request,
        MeetingReportAIService $aiService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $rawMeetingText = $data['rawMeetingText'] ?? '';

        if (empty(trim($rawMeetingText))) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Le texte du meeting ne peut pas être vide'
            ], 400);
        }

        $result = $aiService->generateMeetingReport($rawMeetingText);

        if ($result['success']) {
            return new JsonResponse([
                'success' => true,
                'message' => 'Meeting report généré avec succès',
                'data' => [
                    'discussionPoints' => $result['discussionPoints'],
                    'decisionsMade' => $result['decisionsMade'],
                    'actionItems' => $result['actionItems'],
                    'nextSteps' => $result['nextSteps']
                ]
            ]);
        }

        return new JsonResponse([
            'success' => false,
            'error' => $result['error']
        ], 400);
    }
}
