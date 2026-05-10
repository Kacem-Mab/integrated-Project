<?php

namespace App\Service;

use App\Entity\Task;
use App\Entity\User;
use App\Enum\SprintStatus;
use App\Enum\TaskStatus;
use Doctrine\ORM\EntityManagerInterface;

class TaskService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BurndownService $burndownService,
        private EmailNotificationService $emailNotificationService
    ) {
    }

    public function createTask(Task $task, ?User $createdBy = null): void
    {
        // Validate sprint status if task is assigned to a sprint
        if ($task->getSprint() && $task->getSprint()->getStatus() !== SprintStatus::PLANNED) {
            throw new \RuntimeException('Cannot add task: sprint is not in planned status');
        }

        $task->setStatus(TaskStatus::TODO);
        
        // Set creator
        if ($createdBy) {
            $task->setCreatedBy($createdBy);
        }
        
        $this->entityManager->persist($task);
        $this->entityManager->flush();
    }

    public function updateTask(Task $task): void
    {
        // Only allow updates if sprint is PLANNED or task is not in a sprint
        if ($task->getSprint() && $task->getSprint()->getStatus() === SprintStatus::ACTIVE) {
            // In active sprint, only status changes are allowed (handled by updateTaskStatus)
            throw new \RuntimeException('Cannot edit task: sprint is active. Only status changes are allowed.');
        }

        if ($task->getSprint() && $task->getSprint()->getStatus() === SprintStatus::CLOSED) {
            throw new \RuntimeException('Cannot edit task: sprint is closed');
        }

        $this->entityManager->flush();
    }

    public function updateTaskStatus(Task $task, TaskStatus $newStatus): void
    {
        // Check if task is in a sprint
        if ($task->getSprint()) {
            $sprintStatus = $task->getSprint()->getStatus();
            
            // Only allow status changes if sprint is ACTIVE
            if ($sprintStatus !== SprintStatus::ACTIVE) {
                throw new \RuntimeException(
                    'Cannot change task status: sprint is not active. ' .
                    'Sprint status: ' . ($sprintStatus ? $sprintStatus->value : 'unknown')
                );
            }
        }
        
        $currentStatus = $task->getStatus();

        // Validate status transitions
        $validTransitions = [
            TaskStatus::TODO->value => [TaskStatus::IN_PROGRESS->value],
            TaskStatus::IN_PROGRESS->value => [TaskStatus::DONE->value, TaskStatus::BLOCKED->value],
            TaskStatus::BLOCKED->value => [TaskStatus::IN_PROGRESS->value],
            TaskStatus::DONE->value => [], // DONE is locked
        ];

        $currentStatusValue = $currentStatus ? $currentStatus->value : 'todo';
        $allowedTransitions = $validTransitions[$currentStatusValue];
        if (!in_array($newStatus->value, $allowedTransitions)) {
            throw new \RuntimeException('Invalid status transition');
        }

        $task->setStatus($newStatus);

        // Update blocked flag
        if ($newStatus === TaskStatus::BLOCKED) {
            $task->setIsBlocked(true);
        } elseif ($currentStatus === TaskStatus::BLOCKED) {
            $task->setIsBlocked(false);
            $task->setBlockerDescription(null);
        }

        $this->entityManager->flush();

        // Record burndown progress if task is in an active sprint and moved to DONE
        if ($newStatus === TaskStatus::DONE && $task->getSprint() && $task->getSprint()->getStatus() === SprintStatus::ACTIVE) {
            $this->burndownService->recordDailyProgress($task->getSprint());
        }
    }

    public function deleteTask(Task $task, ?User $deletedBy = null): void
    {
        // Only allow deletion if sprint is PLANNED or task is not in a sprint
        if ($task->getSprint() && $task->getSprint()->getStatus() !== SprintStatus::PLANNED) {
            throw new \RuntimeException('Cannot delete task: sprint is not in planned status');
        }

        $project = $task->getProject();
        $supervisor = $project ? $project->getSupervisor() : null;
        $assignedStudent = $task->getAssignedTo();

        $this->entityManager->remove($task);
        $this->entityManager->flush();

        // Send email notifications
        if ($deletedBy && $supervisor) {
            // Check who deleted the task
            if ($deletedBy->getId() === $supervisor->getId()) {
                // Supervisor deleted the task - notify assigned student
                if ($assignedStudent) {
                    $this->emailNotificationService->sendTaskDeletedBySupervisor($task, $assignedStudent, $supervisor);
                }
            } else {
                // Student deleted the task - notify supervisor
                $this->emailNotificationService->sendTaskDeletedByStudent($task, $deletedBy, $supervisor);
            }
        }
    }
}
