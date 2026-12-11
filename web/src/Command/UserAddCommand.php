<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Command;

use App\Security\User;
use App\Security\UserStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:user:add', description: 'Benutzer anlegen oder Passwort ändern')]
final class UserAddCommand extends Command
{
    public function __construct(
        private readonly UserStore $users,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('username', InputArgument::REQUIRED, 'Benutzername (Kleinbuchstaben, Ziffern, . _ - @)')
            ->addOption('password-stdin', null, InputOption::VALUE_NONE, 'Passwort von STDIN lesen (für Skripte)')
            ->setHelp(<<<'HELP'
                Legt einen Benutzer an. Existiert er schon, wird sein Passwort ersetzt.

                  <info>docker compose exec -u www-data web bin/console app:user:add mueller</info>

                Das Passwort wird zweimal abgefragt und nur als Hash gespeichert.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $name = UserStore::normalize((string) $input->getArgument('username'));
        if (!UserStore::isValidName($name)) {
            $io->error('Ungültiger Benutzername. Erlaubt: 2–64 Zeichen aus a–z, 0–9, . _ - @');

            return Command::INVALID;
        }

        if ($input->getOption('password-stdin')) {
            $password = rtrim((string) stream_get_contents(\STDIN), "\r\n");
        } else {
            $password = (string) $io->askHidden('Passwort (mind. 10 Zeichen)');
            if ($password !== (string) $io->askHidden('Passwort wiederholen')) {
                $io->error('Die Passwörter stimmen nicht überein.');

                return Command::FAILURE;
            }
        }
        if (mb_strlen($password) < 10) {
            $io->error('Das Passwort muss mindestens 10 Zeichen lang sein.');

            return Command::INVALID;
        }

        $exists = null !== $this->users->find($name);
        $hash = $this->hasher->hashPassword(new User($name, ''), $password);
        $this->users->save($name, $hash);

        $io->success(\sprintf('Benutzer "%s" %s.', $name, $exists ? 'aktualisiert' : 'angelegt'));

        return Command::SUCCESS;
    }
}
