<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Controller;

use App\Security\UserStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $auth, UserStore $users): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_index');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $auth->getLastUsername(),
            'error' => $auth->getLastAuthenticationError(),
            'no_users' => !$users->hasAny(),
        ]);
    }

    #[Route('/logout', name: 'app_logout', methods: ['GET'])]
    public function logout(): never
    {
        throw new \LogicException('Wird von der Firewall abgefangen.');
    }

    #[Route('/info', name: 'app_info', methods: ['GET'])]
    public function info(): Response
    {
        return $this->render('info.html.twig');
    }
}
