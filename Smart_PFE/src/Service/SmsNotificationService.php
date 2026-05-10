<?php

namespace App\Service;

use App\Entity\Sprint;
use App\Entity\Task;
use App\Entity\User;
use Psr\Log\LoggerInterface;

/**
 * SMS Notification Service (Stub Implementation)
 * 
 * This is a placeholder service for SMS notifications.
 * SMS functionality is not yet implemented.
 * All methods return false to indicate SMS was not sent.
 */
class SmsNotificationService
{
    public function __construct(
        private LoggerInterface $logger,
        private ?string $twilioAccountSid = null,
        private ?string $twilioAuthToken = null,
        private ?string $twilioPhoneNumber = null,
        private bool $smsEnabled = false
    ) {
    }

    /**
     * Send SMS notification when a sprint is assigned to a student
     * 
     * @param Sprint $sprint
     * @param User $student
     * @return bool Always returns false (not implemented)
     */
    public function notifySprintAssignment(Sprint $sprint, User $student): bool
    {
        $this->logger->info('SMS notification skipped (not implemented)', [
            'type' => 'sprint_assignment',
            'sprint_id' => $sprint->getId(),
            'student_id' => $student->getId(),
        ]);

        return false;
    }

    /**
     * Send SMS notification when a task is assigned to a student
     * 
     * @param Task $task
     * @param User $student
     * @return bool Always returns false (not implemented)
     */
    public function notifyTaskAssignment(Task $task, User $student): bool
    {
        $this->logger->info('SMS notification skipped (not implemented)', [
            'type' => 'task_assignment',
            'task_id' => $task->getId(),
            'student_id' => $student->getId(),
        ]);

        return false;
    }

    /**
     * Send SMS notification when a sprint is unassigned
     * 
     * @param Sprint $sprint
     * @param User $student
     * @return bool Always returns false (not implemented)
     */
    public function notifySprintUnassignment(Sprint $sprint, User $student): bool
    {
        $this->logger->info('SMS notification skipped (not implemented)', [
            'type' => 'sprint_unassignment',
            'sprint_id' => $sprint->getId(),
            'student_id' => $student->getId(),
        ]);

        return false;
    }
}
