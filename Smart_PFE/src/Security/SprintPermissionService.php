<?php

namespace App\Security;

use App\Entity\Sprint;
use App\Entity\User;
use App\Enum\ProjectMemberStatus;
use App\Enum\UserRole;
use Psr\Log\LoggerInterface;

class SprintPermissionService
{
    public function __construct(
        private LoggerInterface $logger
    ) {
    }

    /**
     * Check if user can modify sprint (edit/delete)
     */
    public function canModifySprint(User $user, Sprint $sprint): bool
    {
        // Supervisors can always modify sprints in their projects
        if ($this->isSupervisor($user) && $this->isSupervisorOfProject($user, $sprint)) {
            return true;
        }

        // If sprint is assigned to specific student
        if ($sprint->getAssignedTo()) {
            return $sprint->getAssignedTo()->getId() === $user->getId();
        }

        // If no assignment, any team member can modify (team sprint)
        return $this->isTeamMember($user, $sprint);
    }

    /**
     * Check if user can view sprint (read-only access)
     */
    public function canViewSprint(User $user, Sprint $sprint): bool
    {
        $project = $sprint->getProject();

        // Validate project exists
        if (!$project) {
            return false;
        }

        // Supervisors can view sprints in their projects
        if ($this->isSupervisor($user) && $this->isSupervisorOfProject($user, $sprint)) {
            return true;
        }

        // Project owner can view
        $owner = $project->getOwner();
        if ($owner && $owner->getId() === $user->getId()) {
            return true;
        }

        // Approved team members can view
        foreach ($project->getMembers() as $member) {
            if ($member->getUser()->getId() === $user->getId() 
                && $member->getStatus() === ProjectMemberStatus::APPROVED) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if user can manage tasks in sprint (add/edit/delete)
     */
    public function canManageTasks(User $user, Sprint $sprint): bool
    {
        // Supervisors can always manage tasks
        if ($this->isSupervisor($user) && $this->isSupervisorOfProject($user, $sprint)) {
            return true;
        }

        // If sprint is assigned to specific student
        if ($sprint->getAssignedTo()) {
            return $sprint->getAssignedTo()->getId() === $user->getId();
        }

        // If no assignment, any team member can manage tasks (team sprint)
        return $this->isTeamMember($user, $sprint);
    }

    /**
     * Get permission details for a user and sprint
     * @return array<string, bool>
     */
    public function getPermissions(User $user, Sprint $sprint): array
    {
        return [
            'canView' => $this->canViewSprint($user, $sprint),
            'canModify' => $this->canModifySprint($user, $sprint),
            'canManageTasks' => $this->canManageTasks($user, $sprint),
            'isAssigned' => $sprint->getAssignedTo() && $sprint->getAssignedTo()->getId() === $user->getId(),
            'isSupervisor' => $this->isSupervisor($user) && $this->isSupervisorOfProject($user, $sprint),
            'isOwner' => $this->isProjectOwner($user, $sprint),
        ];
    }

    /**
     * Get permission error message
     */
    public function getPermissionErrorMessage(User $user, Sprint $sprint, string $action = 'modify'): string
    {
        $assignedTo = $sprint->getAssignedTo();
        
        if ($assignedTo) {
            return sprintf(
                'You do not have permission to %s this sprint. It is assigned to %s.',
                $action,
                $assignedTo->getName()
            );
        }

        return sprintf('You do not have permission to %s this sprint.', $action);
    }

    /**
     * Check if user is a supervisor
     */
    private function isSupervisor(User $user): bool
    {
        return $user->getRoleEnum() === UserRole::SUPERVISOR;
    }

    /**
     * Check if user is supervisor of the sprint's project
     */
    private function isSupervisorOfProject(User $user, Sprint $sprint): bool
    {
        $project = $sprint->getProject();
        if (!$project) {
            return false;
        }
        
        $supervisor = $project->getSupervisor();
        return $supervisor && $supervisor->getId() === $user->getId();
    }

    /**
     * Check if user is the project owner
     */
    private function isProjectOwner(User $user, Sprint $sprint): bool
    {
        $project = $sprint->getProject();
        if (!$project) {
            return false;
        }
        
        $owner = $project->getOwner();
        return $owner && $owner->getId() === $user->getId();
    }

    /**
     * Check if user is a team member (owner or approved member)
     */
    private function isTeamMember(User $user, Sprint $sprint): bool
    {
        $project = $sprint->getProject();
        if (!$project) {
            return false;
        }

        // Check if user is project owner
        $owner = $project->getOwner();
        if ($owner && $owner->getId() === $user->getId()) {
            return true;
        }

        // Check if user is approved team member
        foreach ($project->getMembers() as $member) {
            if ($member->getUser()->getId() === $user->getId() 
                && $member->getStatus() === ProjectMemberStatus::APPROVED) {
                return true;
            }
        }

        return false;
    }

    /**
     * Log permission check (currently unused but kept for future debugging)
     * @phpstan-ignore-next-line
     */
    private function logPermissionCheck(User $user, Sprint $sprint, string $action, bool $granted): void
    {
        $project = $sprint->getProject();
        $userRole = $user->getRoleEnum();
        
        $this->logger->info('Sprint permission check', [
            'user_id' => $user->getId(),
            'user_role' => $userRole ? $userRole->value : 'unknown',
            'sprint_id' => $sprint->getId(),
            'project_id' => $project ? $project->getId() : null,
            'assigned_to' => $sprint->getAssignedTo()?->getId(),
            'action' => $action,
            'granted' => $granted,
        ]);
    }
}
