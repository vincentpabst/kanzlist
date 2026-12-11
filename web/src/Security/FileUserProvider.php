<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Security;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/** @implements UserProviderInterface<User> */
final class FileUserProvider implements UserProviderInterface, PasswordUpgraderInterface
{
    public function __construct(private readonly UserStore $store)
    {
    }

    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        return $this->store->find($identifier)
            ?? throw new UserNotFoundException(\sprintf('Benutzer "%s" nicht gefunden.', $identifier));
    }

    public function refreshUser(UserInterface $user): UserInterface
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException();
        }

        // Gelöschte Benutzer verlieren ihre Sitzung beim nächsten Request
        return $this->loadUserByIdentifier($user->getUserIdentifier());
    }

    public function supportsClass(string $class): bool
    {
        return User::class === $class;
    }

    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if ($user instanceof User) {
            $this->store->save($user->getUserIdentifier(), $newHashedPassword, $user->getRoles());
        }
    }
}
