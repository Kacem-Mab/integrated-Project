<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        // Check if user account is active
        if (!$user->isActive()) {
            throw new CustomUserMessageAccountStatusException('Votre compte a été désactivé par un administrateur. Veuillez contacter le support pour plus d\'informations.');
        }

        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException('Your email address has not been verified.');
        }

        if (!$user->isAccountNonLocked()) {
            $lockedUntil = $user->getLockedUntil();
            $msg = 'Your account is locked.';
            if ($lockedUntil) {
                $msg .= ' Try again after ' . $lockedUntil->format('Y-m-d H:i:s');
            }
            throw new CustomUserMessageAccountStatusException($msg);
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        if (!$user instanceof User) {
            return;
        }

        // Check strictly if active?
        // if (!$user->isActive()) ...
    }
}
