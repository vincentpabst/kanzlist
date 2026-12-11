<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Controller;

use App\Job\JobStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/** JSON-Endpunkte für Statusanzeige und Editor (nur für angemeldete Benutzer). */
#[Route('/api/job/{id}', requirements: ['id' => '[a-z0-9]{8,32}'])]
final class ApiController extends AbstractController
{
    public const CSRF_ID = 'transcript-api';

    public function __construct(private readonly JobStore $jobs)
    {
    }

    #[Route('/status', name: 'api_job_status', methods: ['GET'])]
    public function status(string $id): JsonResponse
    {
        if (!$this->jobs->exists($id)) {
            return new JsonResponse(['error' => 'not found'], 404);
        }
        $m = $this->jobs->meta($id);

        return new JsonResponse(array_intersect_key($m, array_flip(['id', 'status', 'stage', 'progress', 'message', 'error', 'warning'])));
    }

    #[Route('/transcript', name: 'api_job_transcript', methods: ['GET'])]
    public function transcript(string $id): JsonResponse
    {
        $t = $this->jobs->exists($id) ? $this->jobs->transcript($id) : null;

        return null === $t ? new JsonResponse(['error' => 'not ready'], 404) : new JsonResponse($t);
    }

    #[Route('/transcript', name: 'api_job_transcript_save', methods: ['POST'])]
    public function save(string $id, Request $request): JsonResponse
    {
        if (!$this->jobs->exists($id)) {
            return new JsonResponse(['error' => 'not found'], 404);
        }
        if (!$this->isCsrfTokenValid(self::CSRF_ID, (string) $request->headers->get('X-CSRF-Token'))) {
            return new JsonResponse(['error' => 'invalid csrf token'], 403);
        }
        try {
            $data = $request->toArray();
        } catch (\Throwable) {
            return new JsonResponse(['error' => 'invalid json'], 400);
        }
        $t = $this->jobs->saveTranscript($id, $data);

        return new JsonResponse(['ok' => true, 'edited' => $t['edited']]);
    }
}
