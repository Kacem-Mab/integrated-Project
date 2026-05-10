<?php

namespace App\Service;

use App\Entity\Project;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer
    ) {}

    public function sendProjectCreatedEmail(Project $project): void
    {
        // Email au superviseur
        if ($project->getSupervisor() && $project->getSupervisor()->getEmail()) {
            $this->sendEmail(
                $project->getSupervisor()->getEmail(),
                'New Project Created: ' . $project->getTitle(),
                $this->getProjectCreatedTemplate($project)
            );
        }

        // Email à l'étudiant (owner)
        if ($project->getOwner() && $project->getOwner()->getEmail()) {
            $this->sendEmail(
                $project->getOwner()->getEmail(),
                'Your Project Has Been Created: ' . $project->getTitle(),
                $this->getProjectCreatedOwnerTemplate($project)
            );
        }
    }

    public function sendProjectStatusChangedEmail(Project $project, string $oldStatus): void
    {
        if ($project->getOwner() && $project->getOwner()->getEmail()) {
            $this->sendEmail(
                $project->getOwner()->getEmail(),
                'Project Status Updated: ' . $project->getTitle(),
                $this->getProjectStatusChangedTemplate($project, $oldStatus)
            );
        }
    }

    private function sendEmail(string $to, string $subject, string $htmlContent): void
    {
        try {
            $email = (new Email())
                ->from('knanimalek18@gmail.com')
                ->to($to)
                ->subject($subject)
                ->html($htmlContent);

            $this->mailer->send($email);
        } catch (\Exception $e) {
            // Log error but don't break the application
            error_log('Email sending failed: ' . $e->getMessage());
        }
    }

    private function getProjectCreatedTemplate(Project $project): string
    {
        return sprintf('
            <html>
            <body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f5f5f5;">
                <div style="max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;">
                    <h2 style="color: #a94442;">🎉 New Project Created</h2>
                    <p>Hello <strong>%s</strong>,</p>
                    <p>A new project has been assigned to you for supervision:</p>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-left: 4px solid #a94442; margin: 20px 0;">
                        <h3 style="margin-top: 0;">%s</h3>
                        <p><strong>Type:</strong> %s</p>
                        <p><strong>Status:</strong> %s</p>
                        <p><strong>Student:</strong> %s</p>
                        <p><strong>Created:</strong> %s</p>
                    </div>
                    
                    <p style="margin-top: 30px;">
                        <a href="http://127.0.0.1:8000/projects/%d" 
                           style="background: #a94442; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                            View Project
                        </a>
                    </p>
                    
                    <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                    <p style="color: #666; font-size: 12px;">Smart-PFE - Academic Project Management System</p>
                </div>
            </body>
            </html>
        ',
            $project->getSupervisor()->getName(),
            $project->getTitle(),
            $project->getProjectType() ? $project->getProjectType()->value : 'N/A',
            $project->getStatus()->value,
            $project->getOwner()->getName(),
            $project->getCreatedAt()->format('F d, Y'),
            $project->getId()
        );
    }

    private function getProjectCreatedOwnerTemplate(Project $project): string
    {
        return sprintf('
            <html>
            <body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f5f5f5;">
                <div style="max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;">
                    <h2 style="color: #28a745;">✅ Project Created Successfully</h2>
                    <p>Hello <strong>%s</strong>,</p>
                    <p>Your project has been created successfully!</p>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-left: 4px solid #28a745; margin: 20px 0;">
                        <h3 style="margin-top: 0;">%s</h3>
                        <p><strong>Type:</strong> %s</p>
                        <p><strong>Status:</strong> %s</p>
                        <p><strong>Supervisor:</strong> %s</p>
                    </div>
                    
                    <p style="margin-top: 30px;">
                        <a href="http://127.0.0.1:8000/projects/%d" 
                           style="background: #28a745; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                            View Your Project
                        </a>
                    </p>
                    
                    <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                    <p style="color: #666; font-size: 12px;">Smart-PFE - Academic Project Management System</p>
                </div>
            </body>
            </html>
        ',
            $project->getOwner()->getName(),
            $project->getTitle(),
            $project->getProjectType() ? $project->getProjectType()->value : 'N/A',
            $project->getStatus()->value,
            $project->getSupervisor() ? $project->getSupervisor()->getName() : 'Not assigned',
            $project->getId()
        );
    }

    private function getProjectStatusChangedTemplate(Project $project, string $oldStatus): string
    {
        return sprintf('
            <html>
            <body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f5f5f5;">
                <div style="max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;">
                    <h2 style="color: #17a2b8;">🔄 Project Status Updated</h2>
                    <p>Hello <strong>%s</strong>,</p>
                    <p>The status of your project has been updated:</p>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-left: 4px solid #17a2b8; margin: 20px 0;">
                        <h3 style="margin-top: 0;">%s</h3>
                        <p><strong>Old Status:</strong> <span style="color: #dc3545;">%s</span></p>
                        <p><strong>New Status:</strong> <span style="color: #28a745;">%s</span></p>
                    </div>
                    
                    <p style="margin-top: 30px;">
                        <a href="http://127.0.0.1:8000/projects/%d" 
                           style="background: #17a2b8; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block;">
                            View Project
                        </a>
                    </p>
                    
                    <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                    <p style="color: #666; font-size: 12px;">Smart-PFE - Academic Project Management System</p>
                </div>
            </body>
            </html>
        ',
            $project->getOwner()->getName(),
            $project->getTitle(),
            $oldStatus,
            $project->getStatus()->value,
            $project->getId()
        );
    }
}
