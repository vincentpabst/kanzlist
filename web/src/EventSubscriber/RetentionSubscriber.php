<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\EventSubscriber;

use App\Job\JobStore;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Setzt die Löschfrist (JOB_RETENTION_DAYS) ohne Cronjob durch:
 * höchstens einmal pro Stunde, nachdem die Antwort ausgeliefert wurde.
 */
final class RetentionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly JobStore $jobs,
        #[Autowire('%app.retention_days%')] private readonly int $retentionDays,
        #[Autowire('%app.data_dir%')] private readonly string $dataDir,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::TERMINATE => 'onTerminate'];
    }

    public function onTerminate(TerminateEvent $event): void
    {
        if ($this->retentionDays <= 0) {
            return;
        }
        $marker = rtrim($this->dataDir, '/\\') . '/config/.last-purge';
        if (is_file($marker) && filemtime($marker) > time() - 3600) {
            return;
        }
        if (!is_dir(\dirname($marker))) {
            @mkdir(\dirname($marker), 0770, true);
        }
        @touch($marker);

        $deleted = $this->jobs->purgeOlderThan($this->retentionDays);
        if ($deleted) {
            $this->logger?->info('Löschfrist: {n} Job(s) gelöscht', ['n' => \count($deleted), 'ids' => $deleted]);
        }
    }
}
