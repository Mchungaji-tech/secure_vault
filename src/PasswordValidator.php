<?php

namespace App;

class PasswordValidator
{
    public const MIN_LENGTH = 12;
    public const MAX_LENGTH = 128;

    /**
     * Validate a password against security requirements.
     * Returns an array of error messages (empty if valid).
     */
    public static function validate(string $password): array
    {
        $errors = [];

        if (strlen($password) < self::MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . self::MIN_LENGTH . ' characters long.';
        }

        if (strlen($password) > self::MAX_LENGTH) {
            $errors[] = 'Password must not exceed ' . self::MAX_LENGTH . ' characters.';
        }

        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = 'Password must contain at least one lowercase letter.';
        }

        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = 'Password must contain at least one uppercase letter.';
        }

        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain at least one number.';
        }

        if (!preg_match('/[^A-Za-z0-9]/', $password)) {
            $errors[] = 'Password must contain at least one special character.';
        }

        // Check for common weak passwords
        $weakPasswords = [
            'password', 'password123', '123456789', 'qwerty123',
            'abc123', 'letmein', 'admin', 'welcome',
            'password1!', 'iloveyou', 'monkey123', 'football1',
        ];

        if (in_array(strtolower($password), $weakPasswords, true)) {
            $errors[] = 'Password is too common. Please choose a stronger password.';
        }

        // Check for sequential characters
        if (preg_match('/(0123|1234|2345|3456|4567|5678|6789|abcd|qwer)/i', $password)) {
            $errors[] = 'Password contains sequential characters. Please use a more random password.';
        }

        // Check for repeated characters
        if (preg_match('/(.)\1{2,}/', $password)) {
            $errors[] = 'Password contains too many repeated characters.';
        }

        return $errors;
    }

    /**
     * Check if a password is valid (returns true/false).
     */
    public static function isValid(string $password): bool
    {
        return empty(self::validate($password));
    }

    /**
     * Get password strength score (0-7).
     */
    public static function strengthScore(string $password): int
    {
        $score = 0;
        $length = strlen($password);

        if ($length >= 8) $score++;
        if ($length >= 12) $score++;
        if ($length >= 16) $score++;
        if (preg_match('/[a-z]/', $password)) $score++;
        if (preg_match('/[A-Z]/', $password)) $score++;
        if (preg_match('/[0-9]/', $password)) $score++;
        if (preg_match('/[^A-Za-z0-9]/', $password)) $score++;

        return min($score, 7);
    }
}

