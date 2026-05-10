<?php

namespace App\EventListener;

use App\Entity\LoginHistory;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

#[AsEventListener(event: LoginFailureEvent::class, method: 'onLoginFailure')]
class LoginFailureListener
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private RequestStack $requestStack
    ) {
    }

    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $passport = $event->getPassport();
        if (!$passport) {
            return;
        }

        $email = $passport->getBadge(\Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge::class)->getUserIdentifier();
        $user = $this->userRepository->findOneBy(['email' => $email]);

        $request = $this->requestStack->getCurrentRequest();
        $ip = $request ? $request->getClientIp() : 'unknown';

        // Log history
        $history = new LoginHistory();
        $history->setEmailAttempted($email);
        $history->setIpAddress($ip);
        $history->setStatus('FAILURE');
        if ($user) {
            $history->setUser($user);

            // Increment failed attempts
            $user->incrementFailedLoginAttempts();

            if ($user->getFailedLoginAttempts() >= 5) {
                $user->setLockedUntil(new \DateTime('+30 minutes'));
                $history->setStatus('LOCKED_OUT');
            }

            $this->entityManager->persist($user);
        }

        $this->entityManager->persist($history);
        $this->entityManager->flush();
    }
}
