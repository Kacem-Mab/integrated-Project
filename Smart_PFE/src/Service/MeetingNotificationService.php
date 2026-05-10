<?php

namespace App\Service;

use App\Entity\Meeting;
use App\Entity\User;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Psr\Log\LoggerInterface;

class MeetingNotificationService
{
    public function __construct(
        private MailerInterface $mailer,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Send meeting invitation emails to participants
     */
    public function sendMeetingInvitation(Meeting $meeting, array $participants): void
    {
        foreach ($participants as $participant) {
            try {
                $this->sendInvitationEmail($meeting, $participant);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send meeting invitation email', [
                    'meeting_id' => $meeting->getId(),
                    'participant_id' => $participant->getId(),
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Send meeting update notification to participants
     */
    public function sendMeetingUpdate(Meeting $meeting, array $participants): void
    {
        foreach ($participants as $participant) {
            try {
                $this->sendUpdateEmail($meeting, $participant);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send meeting update email', [
                    'meeting_id' => $meeting->getId(),
                    'participant_id' => $participant->getId(),
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    /**
     * Send meeting cancellation notification
     */
    public function sendMeetingCancellation(Meeting $meeting, array $participants): void
    {
        foreach ($participants as $participant) {
            try {
                $this->sendCancellationEmail($meeting, $participant);
            } catch (\Exception $e) {
                $this->logger->error('Failed to send meeting cancellation email', [
                    'meeting_id' => $meeting->getId(),
                    'participant_id' => $participant->getId(),
                    'error' => $e->getMessage()
                ]);
            }
        }
    }

    private function sendInvitationEmail(Meeting $meeting, User $participant): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('noreply@smartpfe.com', 'Smart PFE'))
            ->to(new Address($participant->getEmail(), $participant->getName()))
            ->subject('📅 New Meeting Invitation: ' . $meeting->getProject()->getTitle())
            ->htmlTemplate('emails/meeting_invitation.html.twig')
            ->context([
                'meeting' => $meeting,
                'participant' => $participant,
            ]);

        $this->mailer->send($email);
        
        $this->logger->info('Meeting invitation email sent', [
            'meeting_id' => $meeting->getId(),
            'participant_email' => $participant->getEmail()
        ]);
    }

    private function sendUpdateEmail(Meeting $meeting, User $participant): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('noreply@smartpfe.com', 'Smart PFE'))
            ->to(new Address($participant->getEmail(), $participant->getName()))
            ->subject('🔄 Meeting Updated: ' . $meeting->getProject()->getTitle())
            ->htmlTemplate('emails/meeting_update.html.twig')
            ->context([
                'meeting' => $meeting,
                'participant' => $participant,
            ]);

        $this->mailer->send($email);
        
        $this->logger->info('Meeting update email sent', [
            'meeting_id' => $meeting->getId(),
            'participant_email' => $participant->getEmail()
        ]);
    }

    private function sendCancellationEmail(Meeting $meeting, User $participant): void
    {
        $email = (new TemplatedEmail())
            ->from(new Address('noreply@smartpfe.com', 'Smart PFE'))
            ->to(new Address($participant->getEmail(), $participant->getName()))
            ->subject('❌ Meeting Cancelled: ' . $meeting->getProject()->getTitle())
            ->htmlTemplate('emails/meeting_cancellation.html.twig')
            ->context([
                'meeting' => $meeting,
                'participant' => $participant,
            ]);

        $this->mailer->send($email);
        
        $this->logger->info('Meeting cancellation email sent', [
            'meeting_id' => $meeting->getId(),
            'participant_email' => $participant->getEmail()
        ]);
    }
}
