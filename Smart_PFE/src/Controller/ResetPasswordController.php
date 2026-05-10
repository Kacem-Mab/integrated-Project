<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ChangePasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/reset-password')]
class ResetPasswordController extends AbstractController
{
    public function __construct(private EntityManagerInterface $entityManager, private MailerInterface $mailer)
    {
    }

    #[Route('', name: 'app_forgot_password_request')]
    public function request(Request $request): Response
    {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return $this->processSendingPasswordResetEmail(
                $form->get('email')->getData()
            );
        }

        return $this->render('reset_password/request.html.twig', [
            'requestForm' => $form->createView(),
        ]);
    }

    #[Route('/reset/{token}', name: 'app_reset_password')]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, string $token = null): Response
    {
        if (null === $token) {
            throw $this->createNotFoundException('No reset password token found in the URL or in the session.');
        }

        $user = $this->entityManager->getRepository(User::class)->findOneBy(['passwordResetToken' => $token]);

        if (null === $user) {
            throw $this->createNotFoundException('No user found for this reset token.');
        }

        // Check expiration
        if ($user->getPasswordResetExpires() < new \DateTime()) {
            $this->addFlash('reset_password_error', 'Password reset token has expired.');
            return $this->redirectToRoute('app_forgot_password_request');
        }

        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // A password reset token should be used only once, remove it.
            $user->setPasswordResetToken(null);
            $user->setPasswordResetExpires(null);

            // Encode(hash) the plain password, and set it.
            $encodedPassword = $passwordHasher->hashPassword(
                $user,
                $form->get('plainPassword')->getData()
            );

            $user->setPassword($encodedPassword);

            // Audit
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('PASSWORD_RESET_COMPLETED');
            $audit->setUser($user);
            $audit->setIpAddress($request->getClientIp());
            $this->entityManager->persist($audit);

            $this->entityManager->flush();

            // The session is cleaned up after the password has been changed.
            $this->cleanSessionAfterReset();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('reset_password/reset.html.twig', [
            'resetForm' => $form->createView(),
        ]);
    }

    private function processSendingPasswordResetEmail(string $emailFormData): RedirectResponse
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'email' => $emailFormData,
        ]);

        // Do not reveal whether a user account was found or not.
        if (!$user) {
            return $this->redirectToRoute('app_check_email');
        }

        try {
            // Generate token
            $resetToken = bin2hex(random_bytes(32));
            $user->setPasswordResetToken($resetToken);
            $user->setPasswordResetExpires(new \DateTime('+1 hour'));

            // Audit
            $audit = new \App\Entity\AuditLog();
            $audit->setAction('PASSWORD_RESET_REQUESTED');
            $audit->setUser($user);
            $audit->setDetails(['email' => $user->getEmail()]);
            // Ip not easily valid here as we found user by email form data, but can try request if available or passed
            // In processSendingPasswordResetEmail we don't have request object, so leaving IP null or passing it down
            $this->entityManager->persist($audit);

            $this->entityManager->flush();

            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@smart-pfe.com', 'Smart PFE Mail Bot'))
                ->to($user->getEmail())
                ->subject('Your password reset request')
                ->htmlTemplate('reset_password/email.html.twig')
                ->context([
                    'resetToken' => $resetToken,
                ])
            ;

            $this->mailer->send($email);

        } catch (\Exception $e) {
            // Handle error
        }

        return $this->redirectToRoute('app_check_email');
    }

    #[Route('/check-email', name: 'app_check_email')]
    public function checkEmail(): Response
    {
        return $this->render('reset_password/check_email.html.twig');
    }

    private function cleanSessionAfterReset(): void
    {
        // Logic to clear session if needed
    }
}
