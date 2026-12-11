<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Controller;

use App\Export\Exporter;
use App\Job\JobStore;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route(requirements: ['id' => '[a-z0-9]{8,32}'])]
final class JobController extends AbstractController
{
    private const LANGUAGES = [
        'de' => 'Deutsch', 'en' => 'Englisch', 'auto' => 'Automatisch erkennen', 'fr' => 'Französisch',
        'es' => 'Spanisch', 'it' => 'Italienisch', 'nl' => 'Niederländisch', 'pl' => 'Polnisch',
        'tr' => 'Türkisch', 'ar' => 'Arabisch', 'uk' => 'Ukrainisch', 'ru' => 'Russisch',
    ];

    public function __construct(private readonly JobStore $jobs)
    {
    }

    #[Route('/', name: 'app_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('job/index.html.twig', [
            'jobs' => $this->jobs->all(),
            'languages' => self::LANGUAGES,
            'extensions' => JobStore::AUDIO_EXT,
        ]);
    }

    #[Route('/upload', name: 'app_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        $wantsJson = str_contains((string) $request->headers->get('Accept'), 'application/json');
        try {
            if (0 === $request->files->count() && (int) $request->server->get('CONTENT_LENGTH') > 0) {
                throw new \RuntimeException('Die Datei ist größer als erlaubt (upload_max_filesize / post_max_size).');
            }
            if (!$this->isCsrfTokenValid('upload', (string) $request->request->get('_token'))) {
                throw new \RuntimeException('Sitzung abgelaufen. Bitte Seite neu laden und erneut versuchen.');
            }
            $file = $request->files->get('audio');
            if (!$file instanceof UploadedFile) {
                throw new \RuntimeException('Keine Datei ausgewählt.');
            }
            if (!$request->request->getBoolean('legal_basis')) {
                throw new \RuntimeException('Bitte bestätigen, dass die Beteiligten über Aufnahme und Transkription informiert wurden bzw. eingewilligt haben.');
            }

            $lang = (string) $request->request->get('language', 'de');
            $num = static fn (string $k): ?int => ($v = min(50, max(0, $request->request->getInt($k)))) > 0 ? $v : null;
            $options = [
                'language' => isset(self::LANGUAGES[$lang]) || preg_match('/^[a-z]{2}$/', $lang) ? $lang : 'de',
                'diarize' => $request->request->getBoolean('diarize'),
                'num_speakers' => $num('num_speakers'),
                'min_speakers' => $num('min_speakers'),
                'max_speakers' => $num('max_speakers'),
            ];
            $title = mb_substr(trim((string) $request->request->get('title', '')), 0, 200);
            $user = $this->getUser()?->getUserIdentifier();
            $id = $this->jobs->create($file, $title, $options, $user);
            // Nachweis: wer hat wann bestätigt, dass die Aufnahme rechtmäßig entstanden ist
            $this->jobs->updateMeta($id, ['legal_basis' => ['confirmed_by' => $user, 'confirmed_at' => time()]]);
        } catch (\Throwable $ex) {
            if ($wantsJson) {
                return new JsonResponse(['error' => $ex->getMessage()], 400);
            }

            return $this->message('Upload fehlgeschlagen', $ex->getMessage(), 400);
        }

        $url = $this->generateUrl('app_job', ['id' => $id]);

        return $wantsJson ? new JsonResponse(['id' => $id, 'url' => $url]) : $this->redirect($url, 303);
    }

    #[Route('/job/{id}', name: 'app_job', methods: ['GET'])]
    public function show(string $id): Response
    {
        $meta = $this->meta($id);
        if ('done' !== ($meta['status'] ?? '') || null === ($transcript = $this->jobs->transcript($id))) {
            return $this->render('job/status.html.twig', ['meta' => $meta]);
        }

        return $this->render('job/editor.html.twig', [
            'meta' => $meta,
            'transcript' => $transcript,
            'formats' => Exporter::FORMATS,
        ]);
    }

    #[Route('/job/{id}/audio', name: 'app_job_audio', methods: ['GET'])]
    public function audio(string $id): Response
    {
        $meta = $this->meta($id);
        $file = $this->jobs->path($id, (string) ($meta['audio_file'] ?? ''));
        if (!is_file($file)) {
            throw new NotFoundHttpException();
        }
        // BinaryFileResponse beherrscht HTTP-Range -> Springen im Player funktioniert
        $response = new BinaryFileResponse($file, 200, [], false, ResponseHeaderBag::DISPOSITION_INLINE, false, false);
        $mime = (string) $response->getFile()->getMimeType();
        if (str_starts_with($mime, 'video/')) {
            $mime = 'audio/' . substr($mime, 6);
        }
        $response->headers->set('Content-Type', '' !== $mime ? $mime : 'application/octet-stream');
        $response->setPrivate();

        return $response;
    }

    #[Route('/job/{id}/delete', name: 'app_job_delete', methods: ['POST'])]
    public function delete(string $id, Request $request): Response
    {
        $this->meta($id);
        $this->checkCsrf($id, $request);
        $this->jobs->delete($id);
        $this->addFlash('ok', 'Aufnahme und Transkript wurden gelöscht.');

        return $this->redirectToRoute('app_index', [], 303);
    }

    #[Route('/job/{id}/requeue', name: 'app_job_requeue', methods: ['POST'])]
    public function requeue(string $id, Request $request): Response
    {
        $this->meta($id);
        $this->checkCsrf($id, $request);
        $this->jobs->requeue($id);

        return $this->redirectToRoute('app_job', ['id' => $id], 303);
    }

    #[Route('/job/{id}/reset', name: 'app_job_reset', methods: ['POST'])]
    public function reset(string $id, Request $request): Response
    {
        $this->meta($id);
        $this->checkCsrf($id, $request);
        $this->jobs->resetTranscript($id);

        return $this->redirectToRoute('app_job', ['id' => $id], 303);
    }

    #[Route('/job/{id}/export/{format}', name: 'app_job_export', requirements: ['format' => 'docx|md|txt|html|srt|vtt|json'], methods: ['GET'])]
    public function export(string $id, string $format, Request $request): Response
    {
        $this->meta($id);
        $t = $this->jobs->transcript($id) ?? throw new NotFoundHttpException();
        $exp = new Exporter($t, [
            'merge' => '0' !== $request->query->get('merge', '1'),
            'timestamps' => '0' !== $request->query->get('timestamps', '1'),
        ]);

        $response = new Response($exp->render($format), 200, ['Content-Type' => Exporter::FORMATS[$format][1]]);
        if ('html' === $format) {
            // Druckansicht: eingebettetes CSS, sonst nichts
            $response->headers->set('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'none'");
        } else {
            $fn = $exp->filename($format);
            $ascii = (string) preg_replace('/[^A-Za-z0-9._-]/', '_', $fn);
            $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $fn, $ascii));
        }
        $response->setPrivate();

        return $response;
    }

    /** @return array<string, mixed> */
    private function meta(string $id): array
    {
        if (!$this->jobs->exists($id)) {
            throw new NotFoundHttpException('Dieser Job existiert nicht (mehr).');
        }

        return $this->jobs->meta($id);
    }

    private function checkCsrf(string $id, Request $request): void
    {
        if (!$this->isCsrfTokenValid('job-' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Ungültiges Formular-Token. Bitte Seite neu laden.');
        }
    }

    private function message(string $title, string $text, int $status = 200): Response
    {
        return $this->render('message.html.twig', ['title' => $title, 'text' => $text], new Response('', $status));
    }
}

