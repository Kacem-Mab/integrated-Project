<?php

namespace App\Service;

use App\Entity\Candidature;
use App\Entity\ProjectOffer;
use App\Entity\Sprint;
use App\Entity\Task;
use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Psr\Log\LoggerInterface;

class EmailNotificationService
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger,
        private UserRepository $userRepository,
        private string $fromEmail = 'belkadhimanaf@gmail.com',
        private string $fromName = 'Smart PFE'
    ) {
    }

    /**
     * Send confirmation email when student applies to an offer
     */
    public function sendApplicationConfirmation(Candidature $candidature): void
    {
        $student = $candidature->getStudent();
        $offer = $candidature->getOffer();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('Application Submitted - ' . $offer->getTitle())
                ->htmlTemplate('emails/candidature/confirmation.html.twig')
                ->context([
                    'candidature' => $candidature,
                    'student' => $student,
                    'offer' => $offer,
                    'establishment' => $offer->getEstablishment(),
                ]);

            $this->mailer->send($email);
            $this->logger->info('Application confirmation email sent', [
                'student_id' => $student->getId(),
                'offer_id' => $offer->getId(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to send application confirmation email', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
            ]);
        }
    }

    /**
     * Send notification when application status changes (accepted/rejected)
     */
    public function sendStatusChangeNotification(Candidature $candidature): void
    {
        $student = $candidature->getStudent();
        $offer = $candidature->getOffer();
        $status = $candidature->getStatus()->value;

        try {
            $subject = $status === 'accepted' 
                ? '🎉 Application Accepted - ' . $offer->getTitle()
                : 'Application Update - ' . $offer->getTitle();

            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject($subject)
                ->htmlTemplate('emails/candidature/status_change.html.twig')
                ->context([
                    'candidature' => $candidature,
                    'student' => $student,
                    'offer' => $offer,
                    'establishment' => $offer->getEstablishment(),
                    'status' => $status,
                ]);

            $this->mailer->send($email);
            $this->logger->info('Status change notification sent', [
                'student_id' => $student->getId(),
                'offer_id' => $offer->getId(),
                'status' => $status,
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to send status change notification', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
            ]);
        }
    }

    /**
     * Send alert to establishment when new application is received
     */
    public function sendNewApplicationAlert(Candidature $candidature): void
    {
        $offer = $candidature->getOffer();
        $establishment = $offer->getEstablishment();
        $student = $candidature->getStudent();
        
        // Get establishment user email - find the first user with ESTABLISHMENT role
        $establishmentUser = null;
        foreach ($establishment->getUsers() as $user) {
            if ($user->getRoleEnum() === \App\Enum\UserRole::ESTABLISHMENT) {
                $establishmentUser = $user;
                break;
            }
        }
        
        if (!$establishmentUser) {
            $this->logger->warning('No establishment user found', [
                'establishment_id' => $establishment->getId(),
            ]);
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($establishmentUser->getEmail(), $establishment->getName()))
                ->subject('New Application Received - ' . $offer->getTitle())
                ->htmlTemplate('emails/establishment/new_application.html.twig')
                ->context([
                    'candidature' => $candidature,
                    'student' => $student,
                    'offer' => $offer,
                    'establishment' => $establishment,
                ]);

            $this->mailer->send($email);
            $this->logger->info('New application alert sent to establishment', [
                'establishment_id' => $establishment->getId(),
                'offer_id' => $offer->getId(),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to send new application alert', [
                'error' => $e->getMessage(),
                'establishment_id' => $establishment->getId(),
            ]);
        }
    }

    /**
     * Send reminder for pending applications
     */
    public function sendPendingApplicationsReminder(User $establishmentUser, array $pendingCandidatures): void
    {
        if (empty($pendingCandidatures)) {
            return;
        }

        $establishment = $establishmentUser->getEstablishment();
        if (!$establishment) {
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($establishmentUser->getEmail(), $establishment->getName()))
                ->subject('Reminder: ' . count($pendingCandidatures) . ' Pending Applications')
                ->htmlTemplate('emails/establishment/pending_reminder.html.twig')
                ->context([
                    'establishment' => $establishment,
                    'pendingCandidatures' => $pendingCandidatures,
                    'count' => count($pendingCandidatures),
                ]);

            $this->mailer->send($email);
            $this->logger->info('Pending applications reminder sent', [
                'establishment_id' => $establishment->getId(),
                'count' => count($pendingCandidatures),
            ]);
        } catch (\Exception $e) {
            $this->logger->error('Failed to send pending applications reminder', [
                'error' => $e->getMessage(),
                'establishment_id' => $establishment->getId(),
            ]);
        }
    }

    /**
     * Send notification to students of the same establishment when a new offer is created
     */
    public function sendNewOfferNotification(ProjectOffer $offer): void
    {
        $establishment = $offer->getEstablishment();
        
        // Get all active students from the SAME establishment
        $allStudents = $this->userRepository->findByRole('STUDENT');
        
        $successCount = 0;
        $errorCount = 0;
        
        foreach ($allStudents as $student) {
            // Only send to active, verified students from the SAME establishment
            if (!$student->isActive() || !$student->isVerified()) {
                continue;
            }
            
            // Check if student belongs to the same establishment
            if ($student->getEstablishment() !== $establishment) {
                continue;
            }
            
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('New Internship Opportunity - ' . $offer->getTitle())
                    ->htmlTemplate('emails/student/new_offer.html.twig')
                    ->context([
                        'offer' => $offer,
                        'student' => $student,
                        'establishment' => $establishment,
                    ]);

                $this->mailer->send($email);
                $successCount++;
            } catch (\Exception $e) {
                $errorCount++;
                $this->logger->error('Failed to send new offer notification to student', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'offer_id' => $offer->getId(),
                ]);
            }
        }
        
        $this->logger->info('New offer notifications sent', [
            'offer_id' => $offer->getId(),
            'establishment_id' => $establishment->getId(),
            'success_count' => $successCount,
            'error_count' => $errorCount,
        ]);
    }

    /**
     * Send notification when a sprint is assigned to a student
     * 
     * @param Sprint $sprint The sprint being assigned
     * @param User $student The student receiving the assignment
     * @return bool True if email was sent successfully, false otherwise
     */
    public function notifySprintAssignment(Sprint $sprint, User $student): bool
    {
        try {
            $project = $sprint->getProject();
            
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('🎯 New Sprint Assigned - ' . $sprint->getName())
                ->htmlTemplate('emails/sprint_assignment.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint assignment notification sent', [
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
                'project_id' => $project->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint assignment notification', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send notification when a sprint is unassigned (becomes team sprint)
     * 
     * @param Sprint $sprint The sprint being unassigned
     * @param User $student The student who was previously assigned
     * @return bool True if email was sent successfully, false otherwise
     */
    public function notifySprintUnassignment(Sprint $sprint, User $student): bool
    {
        try {
            $project = $sprint->getProject();
            
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('🔄 Sprint Assignment Changed - ' . $sprint->getName())
                ->htmlTemplate('emails/sprint_unassignment.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint unassignment notification sent', [
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
                'project_id' => $project->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint unassignment notification', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send notification when a task is assigned to a student
     * 
     * @param Task $task The task being assigned
     * @param User $student The student receiving the assignment
     * @return bool True if email was sent successfully, false otherwise
     */
    public function notifyTaskAssignment(Task $task, User $student): bool
    {
        try {
            $sprint = $task->getSprint();
            $project = $sprint ? $sprint->getProject() : null;
            
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('✅ New Task Assigned - ' . $task->getTitle())
                ->htmlTemplate('emails/task_assignment.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'sprint' => $sprint,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task assignment notification sent', [
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
                'sprint_id' => $sprint ? $sprint->getId() : null,
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task assignment notification', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send notification to all students who have access to a sprint when a new task is added
     * 
     * @param Task $task The task being added
     * @param Sprint $sprint The sprint the task belongs to
     * @return array Array with 'success_count' and 'error_count'
     */
    public function notifyTaskAddedToSprint(Task $task, Sprint $sprint): array
    {
        $project = $sprint->getProject();
        $successCount = 0;
        $errorCount = 0;
        
        // Determine who should receive notifications
        $recipients = [];
        
        if ($sprint->getAssignedTo()) {
            // Sprint is assigned to a specific student
            $recipients[] = $sprint->getAssignedTo();
        } else {
            // Team sprint - notify all team members
            // Add project owner
            if ($project->getOwner()) {
                $recipients[] = $project->getOwner();
            }
            
            // Add approved project members
            foreach ($project->getMembers() as $projectMember) {
                if ($projectMember->getStatus() === \App\Enum\ProjectMemberStatus::APPROVED) {
                    $recipients[] = $projectMember->getUser();
                }
            }
        }
        
        // Remove duplicates
        $recipients = array_unique($recipients, SORT_REGULAR);
        
        // Send email to each recipient
        foreach ($recipients as $student) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('📋 New Task Added to Sprint - ' . $sprint->getName())
                    ->htmlTemplate('emails/task_added_to_sprint.html.twig')
                    ->context([
                        'task' => $task,
                        'student' => $student,
                        'sprint' => $sprint,
                        'project' => $project,
                    ]);

                $this->mailer->send($email);
                $successCount++;
                
                $this->logger->info('Task added to sprint notification sent', [
                    'student_id' => $student->getId(),
                    'task_id' => $task->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
            } catch (\Exception $e) {
                $errorCount++;
                $this->logger->error('Failed to send task added to sprint notification', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'task_id' => $task->getId(),
                ]);
            }
        }
        
        $this->logger->info('Task added to sprint notifications completed', [
            'task_id' => $task->getId(),
            'sprint_id' => $sprint->getId(),
            'success_count' => $successCount,
            'error_count' => $errorCount,
            'total_recipients' => count($recipients),
        ]);
        
        return [
            'success_count' => $successCount,
            'error_count' => $errorCount,
        ];
    }

    /**
     * Send notification to supervisor when a student creates a new sprint
     * 
     * @param Sprint $sprint The sprint being created
     * @param User $student The student who created the sprint
     * @return bool True if email was sent successfully, false otherwise
     */
    public function notifySupervisorSprintCreated(Sprint $sprint, User $student): bool
    {
        $project = $sprint->getProject();
        $supervisor = $project->getSupervisor();
        
        if (!$supervisor) {
            $this->logger->warning('No supervisor found for project', [
                'project_id' => $project->getId(),
            ]);
            return false;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('🎯 New Sprint Created by Student - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/sprint_created.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'project' => $project,
                    'supervisor' => $supervisor,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Supervisor sprint creation notification sent', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
                'project_id' => $project->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send supervisor sprint creation notification', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send notification to supervisor when a student creates a new task
     * 
     * @param Task $task The task being created
     * @param User $student The student who created the task
     * @return bool True if email was sent successfully, false otherwise
     */
    public function notifySupervisorTaskCreated(Task $task, User $student): bool
    {
        $project = $task->getProject();
        $supervisor = $project->getSupervisor();
        
        if (!$supervisor) {
            $this->logger->warning('No supervisor found for project', [
                'project_id' => $project->getId(),
            ]);
            return false;
        }

        try {
            $sprint = $task->getSprint();
            
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('✅ New Task Created by Student - ' . $task->getTitle())
                ->htmlTemplate('emails/supervisor/task_created.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'sprint' => $sprint,
                    'project' => $project,
                    'supervisor' => $supervisor,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Supervisor task creation notification sent', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
                'sprint_id' => $sprint ? $sprint->getId() : null,
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send supervisor task creation notification', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student when supervisor deletes a sprint
     */
    public function sendSprintDeletedBySupervisor(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('🗑️ Sprint Deleted - ' . $sprint->getName())
                ->htmlTemplate('emails/student/sprint_deleted.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint deletion notification sent to student', [
                'student_id' => $student->getId(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
                'project_id' => $project->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint deletion notification to student', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to supervisor when student deletes a sprint
     */
    public function sendSprintDeletedByStudent(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('🗑️ Student Deleted Sprint - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/student_sprint_deleted.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint deletion notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
                'project_id' => $project->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint deletion notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student(s) when supervisor creates a sprint
     */
    public function sendSprintCreatedBySupervisor(Sprint $sprint, User $supervisor): bool
    {
        $project = $sprint->getProject();
        $recipients = $this->getSprintRecipients($sprint);

        if (empty($recipients)) {
            return false;
        }

        $success = true;
        foreach ($recipients as $student) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('✨ New Sprint Created - ' . $sprint->getName())
                    ->htmlTemplate('emails/student/sprint_created.html.twig')
                    ->context([
                        'sprint' => $sprint,
                        'student' => $student,
                        'supervisor' => $supervisor,
                        'project' => $project,
                    ]);

                $this->mailer->send($email);
                
                $this->logger->info('Sprint creation notification sent to student', [
                    'student_id' => $student->getId(),
                    'supervisor_id' => $supervisor->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send sprint creation notification to student', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Send email to supervisor when student creates a sprint
     */
    public function sendSprintCreatedByStudent(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('✨ Student Created Sprint - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/sprint_created.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint creation notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint creation notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student(s) when supervisor updates a sprint
     */
    public function sendSprintUpdatedBySupervisor(Sprint $sprint, User $supervisor): bool
    {
        $project = $sprint->getProject();
        $recipients = $this->getSprintRecipients($sprint);

        if (empty($recipients)) {
            return false;
        }

        $success = true;
        foreach ($recipients as $student) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('📝 Sprint Updated - ' . $sprint->getName())
                    ->htmlTemplate('emails/student/sprint_updated.html.twig')
                    ->context([
                        'sprint' => $sprint,
                        'student' => $student,
                        'supervisor' => $supervisor,
                        'project' => $project,
                    ]);

                $this->mailer->send($email);
                
                $this->logger->info('Sprint update notification sent to student', [
                    'student_id' => $student->getId(),
                    'supervisor_id' => $supervisor->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send sprint update notification to student', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Send email to supervisor when student updates a sprint
     */
    public function sendSprintUpdatedByStudent(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('📝 Student Updated Sprint - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/student_sprint_updated.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint update notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint update notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student(s) when supervisor starts a sprint
     */
    public function sendSprintStartedBySupervisor(Sprint $sprint, User $supervisor): bool
    {
        $project = $sprint->getProject();
        $recipients = $this->getSprintRecipients($sprint);

        if (empty($recipients)) {
            return false;
        }

        $success = true;
        foreach ($recipients as $student) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('🚀 Sprint Started - ' . $sprint->getName())
                    ->htmlTemplate('emails/student/sprint_started.html.twig')
                    ->context([
                        'sprint' => $sprint,
                        'student' => $student,
                        'supervisor' => $supervisor,
                        'project' => $project,
                    ]);

                $this->mailer->send($email);
                
                $this->logger->info('Sprint start notification sent to student', [
                    'student_id' => $student->getId(),
                    'supervisor_id' => $supervisor->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send sprint start notification to student', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Send email to supervisor when student starts a sprint
     */
    public function sendSprintStartedByStudent(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('🚀 Student Started Sprint - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/student_sprint_started.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint start notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint start notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student(s) when supervisor closes a sprint
     */
    public function sendSprintClosedBySupervisor(Sprint $sprint, User $supervisor): bool
    {
        $project = $sprint->getProject();
        $recipients = $this->getSprintRecipients($sprint);

        if (empty($recipients)) {
            return false;
        }

        $success = true;
        foreach ($recipients as $student) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address($this->fromEmail, $this->fromName))
                    ->to(new Address($student->getEmail(), $student->getName()))
                    ->subject('🏁 Sprint Closed - ' . $sprint->getName())
                    ->htmlTemplate('emails/student/sprint_closed.html.twig')
                    ->context([
                        'sprint' => $sprint,
                        'student' => $student,
                        'supervisor' => $supervisor,
                        'project' => $project,
                    ]);

                $this->mailer->send($email);
                
                $this->logger->info('Sprint close notification sent to student', [
                    'student_id' => $student->getId(),
                    'supervisor_id' => $supervisor->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send sprint close notification to student', [
                    'error' => $e->getMessage(),
                    'student_id' => $student->getId(),
                    'sprint_id' => $sprint->getId(),
                ]);
                $success = false;
            }
        }
        
        return $success;
    }

    /**
     * Send email to supervisor when student closes a sprint
     */
    public function sendSprintClosedByStudent(Sprint $sprint, User $student, User $supervisor): bool
    {
        $project = $sprint->getProject();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('🏁 Student Closed Sprint - ' . $sprint->getName())
                ->htmlTemplate('emails/supervisor/student_sprint_closed.html.twig')
                ->context([
                    'sprint' => $sprint,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Sprint close notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send sprint close notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'sprint_id' => $sprint->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student when supervisor creates/assigns a task
     */
    public function sendTaskCreatedBySupervisor(Task $task, User $student, User $supervisor): bool
    {
        $project = $task->getProject();
        $sprint = $task->getSprint();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('✅ New Task Assigned - ' . $task->getTitle())
                ->htmlTemplate('emails/student/task_created.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                    'sprint' => $sprint,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task creation notification sent to student', [
                'student_id' => $student->getId(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task creation notification to student', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student when supervisor updates a task
     */
    public function sendTaskUpdatedBySupervisor(Task $task, User $student, User $supervisor): bool
    {
        $project = $task->getProject();
        $sprint = $task->getSprint();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('📝 Task Updated - ' . $task->getTitle())
                ->htmlTemplate('emails/student/task_updated.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                    'sprint' => $sprint,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task update notification sent to student', [
                'student_id' => $student->getId(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task update notification to student', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to student when supervisor deletes a task
     */
    public function sendTaskDeletedBySupervisor(Task $task, User $student, User $supervisor): bool
    {
        $project = $task->getProject();
        $sprint = $task->getSprint();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($student->getEmail(), $student->getName()))
                ->subject('🗑️ Task Deleted - ' . $task->getTitle())
                ->htmlTemplate('emails/student/task_deleted.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                    'sprint' => $sprint,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task deletion notification sent to student', [
                'student_id' => $student->getId(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task deletion notification to student', [
                'error' => $e->getMessage(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to supervisor when student updates a task
     */
    public function sendTaskUpdatedByStudent(Task $task, User $student, User $supervisor): bool
    {
        $project = $task->getProject();
        $sprint = $task->getSprint();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('📝 Student Updated Task - ' . $task->getTitle())
                ->htmlTemplate('emails/supervisor/student_task_updated.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                    'sprint' => $sprint,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task update notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task update notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Send email to supervisor when student deletes a task
     */
    public function sendTaskDeletedByStudent(Task $task, User $student, User $supervisor): bool
    {
        $project = $task->getProject();
        $sprint = $task->getSprint();

        try {
            $email = (new TemplatedEmail())
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to(new Address($supervisor->getEmail(), $supervisor->getName()))
                ->subject('🗑️ Student Deleted Task - ' . $task->getTitle())
                ->htmlTemplate('emails/supervisor/student_task_deleted.html.twig')
                ->context([
                    'task' => $task,
                    'student' => $student,
                    'supervisor' => $supervisor,
                    'project' => $project,
                    'sprint' => $sprint,
                ]);

            $this->mailer->send($email);
            
            $this->logger->info('Task deletion notification sent to supervisor', [
                'supervisor_id' => $supervisor->getId(),
                'student_id' => $student->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Failed to send task deletion notification to supervisor', [
                'error' => $e->getMessage(),
                'supervisor_id' => $supervisor->getId(),
                'task_id' => $task->getId(),
            ]);
            
            return false;
        }
    }

    /**
     * Helper method to get recipients for sprint notifications
     * Handles both individual and team projects
     */
    private function getSprintRecipients(Sprint $sprint): array
    {
        $project = $sprint->getProject();
        $recipients = [];

        // If sprint is assigned to a specific student
        if ($sprint->getAssignedTo()) {
            $recipients[] = $sprint->getAssignedTo();
        } else {
            // For individual projects or unassigned team sprints, send to project owner
            $owner = $project->getOwner();
            if ($owner) {
                $recipients[] = $owner;
            }

            // For team projects, also send to all approved team members
            if ($project->getProjectType() === \App\Enum\ProjectType::TEAM) {
                foreach ($project->getMembers() as $member) {
                    if ($member->getStatus() === \App\Enum\ProjectMemberStatus::APPROVED) {
                        $user = $member->getUser();
                        // Avoid duplicates
                        if ($user && !in_array($user, $recipients, true)) {
                            $recipients[] = $user;
                        }
                    }
                }
            }
        }

        return $recipients;
    }
}
