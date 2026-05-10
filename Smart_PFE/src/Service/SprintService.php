<?php

namespace App\Service;

use App\Entity\Project;
use App\Entity\Sprint;
use App\Entity\User;
use App\Enum\ProjectStatus;
use App\Enum\SprintStatus;
use App\Repository\SprintRepository;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

class SprintService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SprintRepository $sprintRepository,
        private TaskRepository $taskRepository,
        private EmailNotificationService $emailNotificationService
    ) {
    }

    public function createSprint(Sprint $sprint, Project $project, ?User $createdBy = null): void
    {
        // Validate project status
        if ($project->getStatus() !== ProjectStatus::IN_PROGRESS) {
            throw new \RuntimeException('Cannot create sprint: project is not in progress');
        }

        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();
        
        if (!$startDate || !$endDate) {
            throw new \RuntimeException('Sprint must have start and end dates');
        }

        // Check for overlapping sprints
        $overlapping = $this->sprintRepository->findOverlappingSprints(
            $project,
            $startDate,
            $endDate
        );

        if (!empty($overlapping)) {
            throw new \RuntimeException('Sprint dates overlap with existing sprint');
        }

        // Set sprint number
        $sprintNumber = $this->sprintRepository->getNextSprintNumber($project);
        $sprint->setSprintNumber($sprintNumber);
        $sprint->setProject($project);
        $sprint->setStatus(SprintStatus::PLANNED);
        
        // Set creator
        if ($createdBy) {
            $sprint->setCreatedBy($createdBy);
        }

        $this->entityManager->persist($sprint);
        $this->entityManager->flush();

        // Send email notifications
        $supervisor = $project->getSupervisor();

        if ($createdBy && $supervisor) {
            if ($createdBy->getId() === $supervisor->getId()) {
                // Supervisor created the sprint - notify student(s)
                $this->emailNotificationService->sendSprintCreatedBySupervisor($sprint, $supervisor);
            } else {
                // Student created the sprint - notify supervisor
                $this->emailNotificationService->sendSprintCreatedByStudent($sprint, $createdBy, $supervisor);
            }
        }
    }

    public function updateSprint(Sprint $sprint, ?User $updatedBy = null): void
    {
        // Only allow updates if sprint is PLANNED
        if ($sprint->getStatus() !== SprintStatus::PLANNED) {
            throw new \RuntimeException('Cannot edit sprint: sprint is not in planned status');
        }

        $project = $sprint->getProject();
        $startDate = $sprint->getStartDate();
        $endDate = $sprint->getEndDate();
        
        if (!$project) {
            throw new \RuntimeException('Sprint must belong to a project');
        }
        
        if (!$startDate || !$endDate) {
            throw new \RuntimeException('Sprint must have start and end dates');
        }

        // Check for overlapping sprints
        $overlapping = $this->sprintRepository->findOverlappingSprints(
            $project,
            $startDate,
            $endDate,
            $sprint
        );

        if (!empty($overlapping)) {
            throw new \RuntimeException('Sprint dates overlap with existing sprint');
        }

        $this->entityManager->flush();

        // Send email notifications
        $supervisor = $project->getSupervisor();

        if ($updatedBy && $supervisor) {
            if ($updatedBy->getId() === $supervisor->getId()) {
                // Supervisor updated the sprint - notify student(s)
                $this->emailNotificationService->sendSprintUpdatedBySupervisor($sprint, $supervisor);
            } else {
                // Student updated the sprint - notify supervisor
                $this->emailNotificationService->sendSprintUpdatedByStudent($sprint, $updatedBy, $supervisor);
            }
        }
    }

    public function startSprint(Sprint $sprint, ?User $startedBy = null): void
    {
        if ($sprint->getStatus() !== SprintStatus::PLANNED) {
            throw new \RuntimeException('Cannot start sprint: sprint is not in planned status');
        }

        $project = $sprint->getProject();
        if (!$project) {
            throw new \RuntimeException('Sprint must belong to a project');
        }

        // Check if there's already an active sprint
        $activeSprint = $this->sprintRepository->findActiveSprint($project);
        if ($activeSprint) {
            throw new \RuntimeException('Cannot start sprint: another sprint is already active');
        }

        $sprint->setStatus(SprintStatus::ACTIVE);
        $this->entityManager->flush();

        // Send email notifications
        $supervisor = $project->getSupervisor();
        $owner = $project->getOwner();

        if ($startedBy && $supervisor) {
            if ($startedBy->getId() === $supervisor->getId()) {
                // Supervisor started the sprint - notify student(s)
                $this->emailNotificationService->sendSprintStartedBySupervisor($sprint, $supervisor);
            } else {
                // Student started the sprint - notify supervisor
                // Use the actual user who started it, not just the owner
                $this->emailNotificationService->sendSprintStartedByStudent($sprint, $startedBy, $supervisor);
            }
        }
    }

    public function closeSprint(Sprint $sprint, ?User $closedBy = null): void
    {
        if ($sprint->getStatus() !== SprintStatus::ACTIVE) {
            throw new \RuntimeException('Cannot close sprint: sprint is not active');
        }

        $sprint->setStatus(SprintStatus::CLOSED);
        $this->entityManager->flush();

        // Send email notifications
        $project = $sprint->getProject();
        if (!$project) {
            return;
        }
        
        $supervisor = $project->getSupervisor();
        $owner = $project->getOwner();

        if ($closedBy && $supervisor) {
            if ($closedBy->getId() === $supervisor->getId()) {
                // Supervisor closed the sprint - notify student(s)
                $this->emailNotificationService->sendSprintClosedBySupervisor($sprint, $supervisor);
            } else {
                // Student closed the sprint - notify supervisor
                // Use the actual user who closed it, not just the owner
                $this->emailNotificationService->sendSprintClosedByStudent($sprint, $closedBy, $supervisor);
            }
        }
    }

    /**
     * Get sprint statistics
     * @return array<string, int>
     */
    public function getSprintStatistics(Sprint $sprint): array
    {
        return $this->taskRepository->getSprintStatistics($sprint);
    }

    public function deleteSprint(Sprint $sprint, ?User $deletedBy = null): void
    {
        // Only allow deletion if sprint is PLANNED
        if ($sprint->getStatus() !== SprintStatus::PLANNED) {
            throw new \RuntimeException('Cannot delete sprint: sprint is not in planned status');
        }

        $project = $sprint->getProject();
        if (!$project) {
            throw new \RuntimeException('Sprint must belong to a project');
        }
        
        $supervisor = $project->getSupervisor();
        $owner = $project->getOwner();

        // Move all tasks to product backlog (set sprint to null)
        foreach ($sprint->getTasks() as $task) {
            $task->setSprint(null);
        }

        $this->entityManager->remove($sprint);
        $this->entityManager->flush();

        // Send email notifications
        if ($deletedBy && $supervisor) {
            if ($deletedBy->getId() === $supervisor->getId()) {
                // Supervisor deleted the sprint - notify student(s)
                // Get all recipients for the sprint
                $recipients = $this->getSprintRecipients($sprint, $project);
                foreach ($recipients as $student) {
                    $this->emailNotificationService->sendSprintDeletedBySupervisor($sprint, $student, $supervisor);
                }
            } else {
                // Student deleted the sprint - notify supervisor
                $this->emailNotificationService->sendSprintDeletedByStudent($sprint, $deletedBy, $supervisor);
            }
        }
    }

    /**
     * Helper method to get recipients for sprint notifications
     * @return array<int, User>
     */
    private function getSprintRecipients(Sprint $sprint, Project $project): array
    {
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
