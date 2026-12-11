<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Command;

use App\Security\UserStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:user:list', description: 'Benutzer auflisten oder entfernen')]
final class UserListCommand extends Command
{
    public function __construct(private readonly UserStore $users)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('remove', null, InputOption::VALUE_NONE, 'Den angegebenen Benutzer entfernen')
            ->addArgument('username', InputArgument::OPTIONAL, 'Benutzer (nur mit --remove)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('remove')) {
            $name = (string) $input->getArgument('username');
            if ('' === $name) {
                $io->error('Bitte Benutzernamen angeben: app:user:list --remove <name>');

                return Command::INVALID;
            }
            if (!$this->users->remove($name)) {
                $io->error(\sprintf('Benutzer "%s" existiert nicht.', $name));

                return Command::FAILURE;
            }
            $io->success(\sprintf('Benutzer "%s" entfernt.', UserStore::normalize($name)));

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($this->users->all() as $name => $u) {
            $rows[] = [$name, date('d.m.Y H:i', (int) ($u['created'] ?? 0))];
        }
        if (!$rows) {
            $io->warning('Noch keine Benutzer. Anlegen mit: bin/console app:user:add <name>');

            return Command::SUCCESS;
        }
        $io->table(['Benutzer', 'angelegt'], $rows);
        $io->note('Datei: ' . $this->users->file());

        return Command::SUCCESS;
    }
}
