<?php

namespace App\Controller;

use App\Entity\Meeting;
use App\Entity\MeetingReport;
use App\Entity\Project;
use App\Enum\MeetingStatus;
use App\Enum\MeetingType;
use App\Repository\MeetingRepository;
use App\Repository\ProjectRepository;
use App\Service\MeetingNotificationService;
use App\Service\JitsiMeetingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Dompdf\Dompdf;
use Dompdf\Options;

#[Route('/meetings')]
class MeetingController extends AbstractController
{
    #[Route('/', name: 'meeting_index', methods: ['GET'])]
    public function index(Request $request, MeetingRepository $meetingRepository): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 10;
        
        $search = $request->query->get('search', '');
        $status = $request->query->get('status', '');
        $type = $request->query->get('type', '');
        $sortBy = $request->query->get('sort', 'scheduledDate');
        $sortOrder = $request->query->get('order', 'DESC');
        
        $qb = $meetingRepository->createQueryBuilder('m')
            ->leftJoin('m.project', 'p')
            ->addSelect('p');
        
        if ($search) {
            $qb->andWhere('p.title LIKE :search OR m.location LIKE :search OR m.agenda LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }
        
        if ($status) {
            $qb->andWhere('m.status = :status')
               ->setParameter('status', MeetingStatus::from($status));
        }
        
        if ($type) {
            $qb->andWhere('m.meetingType = :type')
               ->setParameter('type', MeetingType::from($type));
        }
        
        // Afficher tous les meetings de la base de données
        // Pas de filtrage par utilisateur
        
        $qb->orderBy('m.' . $sortBy, $sortOrder);
        
        $totalQuery = clone $qb;
        $total = count($totalQuery->getQuery()->getResult());
        
        $meetings = $qb
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
        
        $totalPages = ceil($total / $limit);
        
        return $this->render('meeting/index.html.twig', [
            'meetings' => $meetings,
            'page' => $page,
            'totalPages' => $totalPages,
            'total' => $total,
            'search' => $search,
            'status' => $status,
            'type' => $type,
            'sortBy' => $sortBy,
            'sortOrder' => $sortOrder,
            'meetingTypes' => MeetingType::cases(),
            'meetingStatuses' => MeetingStatus::cases(),
        ]);
    }

    #[Route('/create', name: 'meeting_create', methods: ['GET', 'POST'])]
    public function create(
        Request $request, 
        EntityManagerInterface $em, 
        ProjectRepository $projectRepository,
        MeetingNotificationService $notificationService,
        JitsiMeetingService $jitsiMeetingService
    ): Response
    {
        $errors = [];
        
        if ($request->isMethod('POST')) {
            // PHP validation
            $projectId = $request->request->get('project_id');
            $meetingType = $request->request->get('meeting_type');
            $scheduledDate = $request->request->get('scheduled_date');
            $duration = $request->request->get('duration');
            $location = $request->request->get('location');
            $agenda = $request->request->get('agenda');
            $participantIds = $request->request->all('participants') ?? [];
            
            // Project validation
            if (empty($projectId)) {
                $errors['project'] = 'Project is required';
            } else {
                $project = $projectRepository->find($projectId);
                if (!$project) {
                    $errors['project'] = 'Project not found';
                }
            }
            
            // Meeting type validation
            if (empty($meetingType)) {
                $errors['meetingType'] = 'Meeting type is required';
            }
            
            // Date validation
            if (empty($scheduledDate)) {
                $errors['scheduledDate'] = 'Date is required';
            } else {
                try {
                    $dateObj = new \DateTime($scheduledDate);
                    $now = new \DateTime();
                    if ($dateObj <= $now) {
                        $errors['scheduledDate'] = 'Date must be in the future';
                    }
                } catch (\Exception $e) {
                    $errors['scheduledDate'] = 'Invalid date format';
                }
            }
            
            // Duration validation
            if (empty($duration)) {
                $errors['duration'] = 'Duration is required';
            } else {
                $durationInt = (int)$duration;
                if ($durationInt < 15) {
                    $errors['duration'] = 'Duration must be at least 15 minutes';
                } elseif ($durationInt > 480) {
                    $errors['duration'] = 'Duration must be at most 480 minutes (8 hours)';
                }
            }
            
            // Location validation
            if (empty($location)) {
                $errors['location'] = 'Location is required';
            } else {
                $locationLen = mb_strlen(trim($location));
                if ($locationLen < 3) {
                    $errors['location'] = 'Location must be at least 3 characters';
                } elseif ($locationLen > 255) {
                    $errors['location'] = 'Location must be at most 255 characters';
                }
            }
            
            // Agenda validation (optional)
            if (!empty($agenda)) {
                $agendaLen = mb_strlen($agenda);
                if ($agendaLen > 2000) {
                    $errors['agenda'] = 'Agenda must be at most 2000 characters';
                }
            }
            
            // If no errors, create the meeting
            if (empty($errors)) {
                $meeting = new Meeting();
                $meeting->setProject($project);
                $meeting->setMeetingType(MeetingType::from($meetingType));
                $meeting->setScheduledDate($dateObj);
                $meeting->setDuration($durationInt);
                $meeting->setLocation(trim($location));
                $meeting->setAgenda($agenda);
                $meeting->setStatus(MeetingStatus::PENDING);
                
                // Si un lien de visioconférence est fourni, le sauvegarder
                if (!empty($meetingLink)) {
                    $meeting->setMeetingLink(trim($meetingLink));
                }
                
                // Add selected participants
                $participants = [];
                if (!empty($participantIds)) {
                    $userRepository = $em->getRepository(\App\Entity\User::class);
                    foreach ($participantIds as $userId) {
                        $user = $userRepository->find($userId);
                        if ($user) {
                            $meeting->addParticipant($user);
                            $participants[] = $user;
                        }
                    }
                }
                
                $em->persist($meeting);
                $em->flush();
                
                // Si la réunion est en ligne, générer automatiquement un lien Jitsi Meet (GRATUIT!)
                if ($meeting->isOnline()) {
                    try {
                        $meetLink = $jitsiMeetingService->generateMeetLink($meeting);
                        $meeting->setMeetingLink($meetLink);
                        $em->flush();
                        
                        $this->addFlash('success', '🎥 Meeting created with Jitsi Meet link!');
                    } catch (\Exception $e) {
                        $this->addFlash('warning', 'Meeting created but video link generation failed: ' . $e->getMessage());
                    }
                }
                
                // Prepare notification list - always include supervisor
                $notificationRecipients = [];
                
                // Add supervisor to notifications (always notified)
                if ($project->getSupervisor()) {
                    $notificationRecipients[$project->getSupervisor()->getId()] = $project->getSupervisor();
                }
                
                // Add selected participants to notifications
                foreach ($participants as $participant) {
                    $notificationRecipients[$participant->getId()] = $participant;
                }
                
                // Send email notifications
                if (!empty($notificationRecipients)) {
                    try {
                        $notificationService->sendMeetingInvitation($meeting, array_values($notificationRecipients));
                        if (!$meeting->isOnline()) {
                            $this->addFlash('success', 'Meeting created successfully and invitations sent to ' . count($notificationRecipients) . ' participant(s) including the supervisor');
                        }
                    } catch (\Exception $e) {
                        $this->addFlash('warning', 'Meeting created but some email notifications failed to send');
                    }
                } else {
                    if (!$meeting->isOnline()) {
                        $this->addFlash('success', 'Meeting created successfully');
                    }
                }
                
                return $this->redirectToRoute('meeting_show', ['id' => $meeting->getId()]);
            }
        }
        
        // Get all projects (optimized with relations)
        $projects = $projectRepository->findAllWithRelations();
        
        // Sort by title
        usort($projects, function($a, $b) {
            return strcmp($a->getTitle(), $b->getTitle());
        });
        
        // Build project members map for JavaScript
        $projectMembersMap = [];
        foreach ($projects as $project) {
            $members = [];
            
            // Add owner
            if ($project->getOwner()) {
                $members[] = [
                    'id' => $project->getOwner()->getId(),
                    'name' => $project->getOwner()->getName(),
                    'email' => $project->getOwner()->getEmail(),
                ];
            }
            
            // Add supervisor
            if ($project->getSupervisor()) {
                $supervisorId = $project->getSupervisor()->getId();
                // Check if not already added (in case owner is also supervisor)
                $alreadyAdded = false;
                foreach ($members as $member) {
                    if ($member['id'] === $supervisorId) {
                        $alreadyAdded = true;
                        break;
                    }
                }
                if (!$alreadyAdded) {
                    $members[] = [
                        'id' => $project->getSupervisor()->getId(),
                        'name' => $project->getSupervisor()->getName(),
                        'email' => $project->getSupervisor()->getEmail(),
                    ];
                }
            }
            
            // Add project members
            foreach ($project->getMembers() as $projectMember) {
                $user = $projectMember->getUser();
                if ($user) {
                    $userId = $user->getId();
                    // Check if not already added
                    $alreadyAdded = false;
                    foreach ($members as $member) {
                        if ($member['id'] === $userId) {
                            $alreadyAdded = true;
                            break;
                        }
                    }
                    if (!$alreadyAdded) {
                        $members[] = [
                            'id' => $user->getId(),
                            'name' => $user->getName(),
                            'email' => $user->getEmail(),
                        ];
                    }
                }
            }
            
            $projectMembersMap[$project->getId()] = $members;
        }
        
        return $this->render('meeting/create.html.twig', [
            'projects' => $projects,
            'meetingTypes' => MeetingType::cases(),
            'projectMembersMap' => $projectMembersMap,
            'errors' => $errors,
        ]);
    }

    #[Route('/api/project/{id}/participants', name: 'meeting_project_participants', methods: ['GET'])]
    public function getProjectParticipants(?Project $project): Response
    {
        if (!$project) {
            return $this->json(['error' => 'Project not found'], 404);
        }
        
        $participants = [];
        
        // Add project owner
        if ($project->getOwner()) {
            $participants[] = [
                'id' => $project->getOwner()->getId(),
                'name' => $project->getOwner()->getName(),
                'role' => $project->getOwner()->getRole()->value,
            ];
        }
        
        // Add project supervisor
        if ($project->getSupervisor()) {
            $participants[] = [
                'id' => $project->getSupervisor()->getId(),
                'name' => $project->getSupervisor()->getName(),
                'role' => $project->getSupervisor()->getRole()->value,
            ];
        }
        
        // Add project members
        foreach ($project->getMembers() as $member) {
            if ($member->getUser()) {
                $participants[] = [
                    'id' => $member->getUser()->getId(),
                    'name' => $member->getUser()->getName(),
                    'role' => $member->getUser()->getRole()->value,
                ];
            }
        }
        
        // Remove duplicates based on user ID
        $uniqueParticipants = [];
        $seenIds = [];
        foreach ($participants as $participant) {
            if (!in_array($participant['id'], $seenIds)) {
                $uniqueParticipants[] = $participant;
                $seenIds[] = $participant['id'];
            }
        }
        
        return $this->json($uniqueParticipants);
    }

    #[Route('/statistics', name: 'meeting_statistics', methods: ['GET'])]
    public function statistics(MeetingRepository $meetingRepository): Response
    {
        $user = $this->getUser();
        
        // Récupérer tous les meetings de la base de données
        $qb = $meetingRepository->createQueryBuilder('m')
            ->leftJoin('m.project', 'p')
            ->addSelect('p');
        
        // Pas de filtrage par utilisateur - afficher tous les meetings
        
        $allMeetings = $qb->getQuery()->getResult();
        
        // Statistics by Status
        $statsByStatus = [
            'pending' => 0,
            'confirmed' => 0,
            'cancelled' => 0,
        ];
        
        foreach ($allMeetings as $meeting) {
            $status = strtolower($meeting->getStatus()->value);
            if (isset($statsByStatus[$status])) {
                $statsByStatus[$status]++;
            }
        }
        
        // Statistics by Type
        $statsByType = [];
        foreach ($allMeetings as $meeting) {
            $type = $meeting->getMeetingType()->value;
            if (!isset($statsByType[$type])) {
                $statsByType[$type] = 0;
            }
            $statsByType[$type]++;
        }
        
        // Statistics by Month (last 6 months)
        $statsByMonth = [];
        $now = new \DateTime();
        for ($i = 5; $i >= 0; $i--) {
            $month = (clone $now)->modify("-$i months");
            $monthKey = $month->format('Y-m');
            $monthLabel = $month->format('M Y');
            $statsByMonth[$monthLabel] = 0;
        }
        
        foreach ($allMeetings as $meeting) {
            $meetingMonth = $meeting->getScheduledDate()->format('M Y');
            if (isset($statsByMonth[$meetingMonth])) {
                $statsByMonth[$meetingMonth]++;
            }
        }
        
        // Average duration
        $totalDuration = 0;
        $meetingsWithDuration = 0;
        foreach ($allMeetings as $meeting) {
            if ($meeting->getDuration()) {
                $totalDuration += $meeting->getDuration();
                $meetingsWithDuration++;
            }
        }
        $avgDuration = $meetingsWithDuration > 0 ? round($totalDuration / $meetingsWithDuration) : 0;
        
        // Meetings by Project
        $statsByProject = [];
        foreach ($allMeetings as $meeting) {
            $projectTitle = $meeting->getProject()->getTitle();
            if (!isset($statsByProject[$projectTitle])) {
                $statsByProject[$projectTitle] = 0;
            }
            $statsByProject[$projectTitle]++;
        }
        arsort($statsByProject);
        $statsByProject = array_slice($statsByProject, 0, 5, true); // Top 5 projects
        
        // Upcoming vs Past
        $now = new \DateTime();
        $upcomingCount = 0;
        $pastCount = 0;
        foreach ($allMeetings as $meeting) {
            if ($meeting->getScheduledDate() > $now) {
                $upcomingCount++;
            } else {
                $pastCount++;
            }
        }
        
        // Meetings with reports
        $meetingsWithReports = 0;
        $totalReports = 0;
        foreach ($allMeetings as $meeting) {
            $reportCount = count($meeting->getReports());
            if ($reportCount > 0) {
                $meetingsWithReports++;
                $totalReports += $reportCount;
            }
        }
        
        return $this->render('meeting/statistics.html.twig', [
            'totalMeetings' => count($allMeetings),
            'statsByStatus' => $statsByStatus,
            'statsByType' => $statsByType,
            'statsByMonth' => $statsByMonth,
            'statsByProject' => $statsByProject,
            'avgDuration' => $avgDuration,
            'upcomingCount' => $upcomingCount,
            'pastCount' => $pastCount,
            'meetingsWithReports' => $meetingsWithReports,
            'totalReports' => $totalReports,
            'completionRate' => count($allMeetings) > 0 ? round(($statsByStatus['confirmed'] / count($allMeetings)) * 100) : 0,
        ]);
    }

    #[Route('/{id}', name: 'meeting_show', methods: ['GET'])]
    public function show(?Meeting $meeting): Response
    {
        if (!$meeting) {
            $this->addFlash('error', 'Meeting not found');
            return $this->redirectToRoute('meeting_index');
        }
        
        return $this->render('meeting/show.html.twig', [
            'meeting' => $meeting
        ]);
    }

    #[Route('/{id}/edit', name: 'meeting_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request, 
        ?Meeting $meeting, 
        EntityManagerInterface $em,
        MeetingNotificationService $notificationService
    ): Response
    {
        if (!$meeting) {
            $this->addFlash('error', 'Meeting not found');
            return $this->redirectToRoute('meeting_index');
        }
        
        $errors = [];
        
        if ($request->isMethod('POST')) {
            // PHP validation
            $meetingType = $request->request->get('meeting_type');
            $scheduledDate = $request->request->get('scheduled_date');
            $duration = $request->request->get('duration');
            $location = $request->request->get('location');
            $agenda = $request->request->get('agenda');
            $participantIds = $request->request->all('participants') ?? [];
            
            // Meeting type validation
            if (empty($meetingType)) {
                $errors['meetingType'] = 'Meeting type is required';
            }
            
            // Date validation
            if (empty($scheduledDate)) {
                $errors['scheduledDate'] = 'Date is required';
            } else {
                try {
                    $dateObj = new \DateTime($scheduledDate);
                    $now = new \DateTime();
                    if ($dateObj <= $now) {
                        $errors['scheduledDate'] = 'Date must be in the future';
                    }
                } catch (\Exception $e) {
                    $errors['scheduledDate'] = 'Invalid date format';
                }
            }
            
            // Duration validation
            if (empty($duration)) {
                $errors['duration'] = 'Duration is required';
            } else {
                $durationInt = (int)$duration;
                if ($durationInt < 15) {
                    $errors['duration'] = 'Duration must be at least 15 minutes';
                } elseif ($durationInt > 480) {
                    $errors['duration'] = 'Duration must be at most 480 minutes (8 hours)';
                }
            }
            
            // Location validation
            if (empty($location)) {
                $errors['location'] = 'Location is required';
            } else {
                $locationLen = mb_strlen(trim($location));
                if ($locationLen < 3) {
                    $errors['location'] = 'Location must be at least 3 characters';
                } elseif ($locationLen > 255) {
                    $errors['location'] = 'Location must be at most 255 characters';
                }
            }
            
            // Agenda validation (optional)
            if (!empty($agenda)) {
                $agendaLen = mb_strlen($agenda);
                if ($agendaLen > 2000) {
                    $errors['agenda'] = 'Agenda must be at most 2000 characters';
                }
            }
            
            // If no errors, update the meeting
            if (empty($errors)) {
                $meeting->setMeetingType(MeetingType::from($meetingType));
                $meeting->setScheduledDate($dateObj);
                $meeting->setDuration($durationInt);
                $meeting->setLocation(trim($location));
                $meeting->setAgenda($agenda);
                
                // Update participants
                foreach ($meeting->getParticipants() as $participant) {
                    $meeting->removeParticipant($participant);
                }
                
                $participants = [];
                if (!empty($participantIds)) {
                    $userRepository = $em->getRepository(\App\Entity\User::class);
                    foreach ($participantIds as $userId) {
                        $user = $userRepository->find($userId);
                        if ($user) {
                            $meeting->addParticipant($user);
                            $participants[] = $user;
                        }
                    }
                }
                
                $em->flush();
                
                // Prepare notification list - always include supervisor
                $notificationRecipients = [];
                
                // Add supervisor to notifications (always notified)
                $project = $meeting->getProject();
                if ($project->getSupervisor()) {
                    $notificationRecipients[$project->getSupervisor()->getId()] = $project->getSupervisor();
                }
                
                // Add selected participants to notifications
                foreach ($participants as $participant) {
                    $notificationRecipients[$participant->getId()] = $participant;
                }
                
                // Send update notifications
                if (!empty($notificationRecipients)) {
                    try {
                        $notificationService->sendMeetingUpdate($meeting, array_values($notificationRecipients));
                        $this->addFlash('success', 'Meeting updated successfully and notifications sent to ' . count($notificationRecipients) . ' participant(s) including the supervisor');
                    } catch (\Exception $e) {
                        $this->addFlash('warning', 'Meeting updated but some email notifications failed to send');
                    }
                } else {
                    $this->addFlash('success', 'Meeting updated successfully');
                }
                
                return $this->redirectToRoute('meeting_show', ['id' => $meeting->getId()]);
            }
        }
        
        // Build project members map for JavaScript
        $project = $meeting->getProject();
        $projectMembers = [];
        
        // Add owner
        if ($project->getOwner()) {
            $projectMembers[] = [
                'id' => $project->getOwner()->getId(),
                'name' => $project->getOwner()->getName(),
                'email' => $project->getOwner()->getEmail(),
            ];
        }
        
        // Add supervisor
        if ($project->getSupervisor()) {
            $supervisorId = $project->getSupervisor()->getId();
            // Check if not already added
            $alreadyAdded = false;
            foreach ($projectMembers as $member) {
                if ($member['id'] === $supervisorId) {
                    $alreadyAdded = true;
                    break;
                }
            }
            if (!$alreadyAdded) {
                $projectMembers[] = [
                    'id' => $project->getSupervisor()->getId(),
                    'name' => $project->getSupervisor()->getName(),
                    'email' => $project->getSupervisor()->getEmail(),
                ];
            }
        }
        
        // Add project members
        foreach ($project->getMembers() as $projectMember) {
            $user = $projectMember->getUser();
            if ($user) {
                $userId = $user->getId();
                // Check if not already added
                $alreadyAdded = false;
                foreach ($projectMembers as $member) {
                    if ($member['id'] === $userId) {
                        $alreadyAdded = true;
                        break;
                    }
                }
                if (!$alreadyAdded) {
                    $projectMembers[] = [
                        'id' => $user->getId(),
                        'name' => $user->getName(),
                        'email' => $user->getEmail(),
                    ];
                }
            }
        }
        
        return $this->render('meeting/edit.html.twig', [
            'meeting' => $meeting,
            'meetingTypes' => MeetingType::cases(),
            'projectMembers' => $projectMembers,
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}/delete', name: 'meeting_delete', methods: ['POST'])]
    public function delete(
        ?Meeting $meeting, 
        EntityManagerInterface $em,
        MeetingNotificationService $notificationService
    ): Response
    {
        if (!$meeting) {
            $this->addFlash('error', 'Meeting not found');
            return $this->redirectToRoute('meeting_index');
        }
        
        // Get participants before deleting
        $participants = $meeting->getParticipants()->toArray();
        
        // Prepare notification list - always include supervisor
        $notificationRecipients = [];
        
        // Add supervisor to notifications (always notified)
        $project = $meeting->getProject();
        if ($project->getSupervisor()) {
            $notificationRecipients[$project->getSupervisor()->getId()] = $project->getSupervisor();
        }
        
        // Add participants to notifications
        foreach ($participants as $participant) {
            $notificationRecipients[$participant->getId()] = $participant;
        }
        
        // First delete all reports linked to this meeting
        foreach ($meeting->getReports() as $report) {
            $em->remove($report);
        }
        
        // Send cancellation notifications
        if (!empty($notificationRecipients)) {
            try {
                $notificationService->sendMeetingCancellation($meeting, array_values($notificationRecipients));
            } catch (\Exception $e) {
                // Log error but continue with deletion
            }
        }
        
        // Then delete the meeting
        $em->remove($meeting);
        $em->flush();
        
        if (!empty($notificationRecipients)) {
            $this->addFlash('success', 'Meeting deleted successfully and cancellation notifications sent to ' . count($notificationRecipients) . ' participant(s) including the supervisor');
        } else {
            $this->addFlash('success', 'Meeting deleted successfully');
        }
        
        return $this->redirectToRoute('meeting_index');
    }

    #[Route('/{id}/export-pdf', name: 'meeting_export_pdf', methods: ['GET'])]
    public function exportPdf(?Meeting $meeting): Response
    {
        if (!$meeting) {
            $this->addFlash('error', 'Meeting not found');
            return $this->redirectToRoute('meeting_index');
        }
        
        $html = $this->renderView('meeting/pdf.html.twig', [
            'meeting' => $meeting,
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
            'Content-Disposition' => 'attachment; filename="meeting-' . $meeting->getId() . '.pdf"',
        ]);
    }

    /**
     * 💾 Sauvegarde le contenu brut du meeting
     */
    #[Route('/{id}/save-content', name: 'meeting_save_content', methods: ['POST'])]
    public function saveContent(
        Request $request,
        ?Meeting $meeting,
        EntityManagerInterface $entityManager
    ): JsonResponse {
        if (!$meeting) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Meeting not found'
            ], 404);
        }

        $data = json_decode($request->getContent(), true);
        $rawContent = $data['rawContent'] ?? '';

        if (empty(trim($rawContent))) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Content cannot be empty'
            ], 400);
        }

        $meeting->setRawContent($rawContent);
        $entityManager->persist($meeting);
        $entityManager->flush();

        return new JsonResponse([
            'success' => true,
            'message' => 'Content saved successfully'
        ]);
    }


}
