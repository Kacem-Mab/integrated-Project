<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class EmailVerifier
{
    public function __construct(
        private MailerInterface $mailer,
        private EntityManagerInterface $entityManager,
        private UrlGeneratorInterface $router
    ) {
    }

    public function sendEmailConfirmation(string $verifyEmailRouteName, UserInterface $user, TemplatedEmail $email): void
    {
        /** @var User $user */
        if (!$user->getVerificationToken()) {
            throw new \LogicException('User must have a verification token.');
        }

        $signedUrl = $this->router->generate($verifyEmailRouteName, [
            'token' => $user->getVerificationToken(),
        ], UrlGeneratorInterface::ABSOLUTE_URL);

        $context = $email->getContext();
        $context['signedUrl'] = $signedUrl;
        $context['expiresAtMessageKey'] = null;
        $context['expiresAtMessageData'] = [];

        $email->context($context);

        $this->mailer->send($email);
    }

    /**
     * @throws \Exception
     */
    public function handleEmailConfirmation(Request $request, UserInterface $user): void
    {
        $token = $request->query->get('token');

        /** @var User $user */
        if (!$token || $token !== $user->getVerificationToken()) {
            throw new \Exception('Invalid or expired verification token.');
        }

        $user->setIsVerified(true);
        $user->setVerificationToken(null);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
    }
}
