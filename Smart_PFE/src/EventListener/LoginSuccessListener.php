<?php

namespace App\EventListener;

use App\Entity\LoginHistory;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

#[AsEventListener(event: LoginSuccessEvent::class, method: 'onLoginSuccess')]
class LoginSuccessListener
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private RequestStack $requestStack
    ) {
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $ip = $request ? $request->getClientIp() : 'unknown';

        // Reset failed attempts
        $user->setFailedLoginAttempts(0);
        $user->setLastLoginAt(new \DateTime());
        $user->setLastLoginIp($ip);

        // Log history
        $history = new LoginHistory();
        $history->setUser($user);
        $history->setEmailAttempted($user->getEmail());
        $history->setIpAddress($ip);
        $history->setStatus('SUCCESS');

        $this->entityManager->persist($user);
        $this->entityManager->persist($history);
        $this->entityManager->flush();
    }
}
