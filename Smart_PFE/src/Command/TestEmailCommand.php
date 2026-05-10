<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsCommand(
    name: 'app:test-email',
    description: 'Test email configuration by sending a test email',
)]
class TestEmailCommand extends Command
{
    public function __construct(
        private MailerInterface $mailer
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('📧 Testing Email Configuration');

        try {
            $email = (new Email())
                ->from('knanimalek18@gmail.com')
                ->to('knanimalek18@gmail.com')
                ->subject('✅ Test Email from Smart-PFE')
                ->html('
                    <html>
                    <body style="font-family: Arial, sans-serif; padding: 20px; background-color: #f5f5f5;">
                        <div style="max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px;">
                            <h2 style="color: #28a745;">✅ Email Configuration Test</h2>
                            <p>Hello!</p>
                            <p>If you receive this email, your email configuration is working correctly!</p>
                            
                            <div style="background: #d4edda; padding: 20px; border-left: 4px solid #28a745; margin: 20px 0;">
                                <h3 style="margin-top: 0; color: #155724;">Configuration Details</h3>
                                <p><strong>From:</strong> knanimalek18@gmail.com</p>
                                <p><strong>To:</strong> knanimalek18@gmail.com</p>
                                <p><strong>Transport:</strong> Gmail SMTP</p>
                                <p><strong>Date:</strong> ' . date('F d, Y H:i:s') . '</p>
                            </div>
                            
                            <p style="margin-top: 30px; color: #666;">
                                This is an automated test email from Smart-PFE Academic Project Management System.
                            </p>
                            
                            <hr style="margin: 30px 0; border: none; border-top: 1px solid #ddd;">
                            <p style="color: #666; font-size: 12px;">Smart-PFE - Academic Project Management System</p>
                        </div>
                    </body>
                    </html>
                ');

            $io->section('Sending test email...');
            $io->text([
                'From: knanimalek18@gmail.com',
                'To: knanimalek18@gmail.com',
                'Subject: ✅ Test Email from Smart-PFE',
            ]);

            $this->mailer->send($email);

            $io->success([
                'Email sent successfully!',
                'Check your inbox at: knanimalek18@gmail.com',
                'If you don\'t see it, check your spam folder.',
            ]);

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $io->error([
                'Failed to send email!',
                'Error: ' . $e->getMessage(),
            ]);

            $io->section('Troubleshooting Tips:');
            $io->listing([
                'Check your MAILER_DSN in .env file',
                'Verify your Gmail App Password is correct',
                'Make sure 2FA is enabled on your Gmail account',
                'Check if port 587 (SMTP) is not blocked by firewall',
                'Clear cache: php bin/console cache:clear',
            ]);

            return Command::FAILURE;
        }
    }
}
