<?php

declare(strict_types=1);

/*
 * Kanzlist – lokale Transkription für die öffentliche Verwaltung
 * Copyright (c) 2026 Vincent Pabst. Alle Rechte vorbehalten.
 */

namespace App\Security;

use App\Job\JobStore;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Benutzer in <DATA_DIR>/config/users.json (nur gehashte Passwörter).
 * Verwaltung über die Konsole: bin/console app:user:add|remove|list
 */
final class UserStore
{
    private readonly string $file;

    public function __construct(#[Autowire('%app.data_dir%')] string $dataDir)
    {
        $this->file = rtrim($dataDir, '/\\') . '/config/users.json';
    }

    public function file(): string
    {
        return $this->file;
    }

    /** @return array<string, array{hash: string, roles: list<string>, created: int}> */
    public function all(): array
    {
        $data = JobStore::readJson($this->file) ?? [];
        ksort($data);

        return $data;
    }

    public function hasAny(): bool
    {
        return [] !== $this->all();
    }

    public function find(string $username): ?User
    {
        $u = $this->all()[self::normalize($username)] ?? null;

        return $u ? new User(self::normalize($username), $u['hash'], $u['roles'] ?? ['ROLE_USER']) : null;
    }

    /** @param list<string> $roles */
    public function save(string $username, string $hash, array $roles = ['ROLE_USER']): void
    {
        $data = $this->all();
        $key = self::normalize($username);
        $data[$key] = ['hash' => $hash, 'roles' => $roles, 'created' => $data[$key]['created'] ?? time()];
        $this->write($data);
    }

    public function remove(string $username): bool
    {
        $data = $this->all();
        $key = self::normalize($username);
        if (!isset($data[$key])) {
            return false;
        }
        unset($data[$key]);
        $this->write($data);

        return true;
    }

    public static function normalize(string $username): string
    {
        return mb_strtolower(trim($username));
    }

    public static function isValidName(string $username): bool
    {
        return (bool) preg_match('/^[a-z0-9._@\-]{2,64}$/', self::normalize($username));
    }

    /** @param array<string, mixed> $data */
    private function write(array $data): void
    {
        $dir = \dirname($this->file);
        if (!is_dir($dir) && !@mkdir($dir, 0770, true)) {
            throw new \RuntimeException('Verzeichnis ' . $dir . ' kann nicht angelegt werden.');
        }
        JobStore::writeJson($this->file, $data);
        @chmod($this->file, 0660);
    }
}
