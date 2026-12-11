<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Command;

use App\Job\JobStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:jobs:purge', description: 'Aufnahmen und Transkripte nach Ablauf der Löschfrist löschen')]
final class JobsPurgeCommand extends Command
{
    public function __construct(
        private readonly JobStore $jobs,
        #[Autowire('%app.retention_days%')] private readonly int $retentionDays,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('days', null, InputOption::VALUE_REQUIRED, 'Alles löschen, was älter als so viele Tage ist (Standard: JOB_RETENTION_DAYS)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $days = null !== $input->getOption('days') ? (int) $input->getOption('days') : $this->retentionDays;
        if ($days <= 0) {
            $io->warning('Keine Löschfrist gesetzt (JOB_RETENTION_DAYS=0). Nichts gelöscht.');

            return Command::SUCCESS;
        }
        $deleted = $this->jobs->purgeOlderThan($days);
        $io->success(\sprintf('%d Job(s) älter als %d Tage gelöscht.', \count($deleted), $days));

        return Command::SUCCESS;
    }
}
