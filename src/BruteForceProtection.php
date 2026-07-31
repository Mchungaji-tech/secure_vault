<?php

namespace App;

class BruteForceProtection
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900;
    private const DATA_FILE = __DIR__ . '/../data/bruteforce.json';

    private static function ensureDataFile(): void
    {
        if (!is_file(self::DATA_FILE)) {
            file_put_contents(self::DATA_FILE, json_encode([], JSON_THROW_ON_ERROR));
        }
    }

    private static function getData(): array
    {
        self::ensureDataFile();
        $content = file_get_contents(self::DATA_FILE);
        $data = json_decode($content, true);

        return is_array($data) ? $data : [];
    }

    private static function setData(array $data): void
    {
        self::ensureDataFile();
        file_put_contents(self::DATA_FILE, json_encode($data, JSON_THROW_ON_ERROR));
    }

    private static function getKey(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $username = trim($_POST['username'] ?? '');

        return hash('sha256', $ip . ':' . strtolower($username));
    }

    private static function prune(array $data): array
    {
        $now = time();
        $currentKey = self::getKey();

        foreach ($data as $key => $entry) {
            if ($key === $currentKey) {
                continue;
            }

            if (isset($entry['locked_until']) && $entry['locked_until'] > $now) {
                continue;
            }

            if (!isset($entry['locked_until']) || $entry['locked_until'] <= $now) {
                unset($data[$key]);
            }
        }

        return $data;
    }

    public static function recordFailure(): array
    {
        $data = self::getData();
        $key = self::getKey();
        $data = self::prune($data);

        $now = time();
        if (isset($data[$key]['locked_until']) && $data[$key]['locked_until'] > $now) {
            return [
                'locked' => true,
                'remaining_seconds' => $data[$key]['locked_until'] - $now,
                'attempts' => $data[$key]['attempts'] ?? 0,
            ];
        }

        $data[$key] = [
            'attempts' => ($data[$key]['attempts'] ?? 0) + 1,
            'last_failed' => $now,
            'locked_until' => ($data[$key]['attempts'] ?? 0) + 1 >= self::MAX_ATTEMPTS ? $now + self::LOCKOUT_SECONDS : null,
        ];

        self::setData($data);

        return [
            'locked' => false,
            'remaining_seconds' => 0,
            'attempts' => $data[$key]['attempts'],
            'max_attempts' => self::MAX_ATTEMPTS,
        ];
    }

    public static function clear(): void
    {
        $data = self::getData();
        $key = self::getKey();
        unset($data[$key]);
        self::setData($data);
    }

    public static function isLockedOut(): array
    {
        $data = self::getData();
        $key = self::getKey();
        $data = self::prune($data);
        $now = time();

        if (isset($data[$key]['locked_until']) && $data[$key]['locked_until'] > $now) {
            return [
                'locked' => true,
                'remaining_seconds' => $data[$key]['locked_until'] - $now,
                'attempts' => $data[$key]['attempts'] ?? 0,
            ];
        }

        return ['locked' => false];
    }

    public static function resetOnSuccess(): void
    {
        self::clear();
    }
}

