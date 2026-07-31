<?php

namespace App;

class CsrfProtection
{
    private const TOKEN_LENGTH = 32;
    private const SESSION_KEY = 'csrf_token';
    private const TOKEN_EXPIRY = 3600; // 1 hour

    /**
     * Generate a new CSRF token and store it in the session.
     */
    public static function generateToken(): string
    {
        $token = bin2hex(random_bytes(self::TOKEN_LENGTH));
        $_SESSION[self::SESSION_KEY] = $token;
        $_SESSION[self::SESSION_KEY . '_expires'] = time() + self::TOKEN_EXPIRY;

        return $token;
    }

    /**
     * Get the current CSRF token, generating one if it doesn't exist or has expired.
     */
    public static function getToken(): string
    {
        $token = $_SESSION[self::SESSION_KEY] ?? null;
        $expires = $_SESSION[self::SESSION_KEY . '_expires'] ?? 0;

        if ($token === null || time() > $expires) {
            return self::generateToken();
        }

        return $token;
    }

    /**
     * Validate the provided CSRF token against the session token.
     */
    public static function validateToken(string $token): bool
    {
        $sessionToken = $_SESSION[self::SESSION_KEY] ?? null;
        $expires = $_SESSION[self::SESSION_KEY . '_expires'] ?? 0;

        if ($sessionToken === null || time() > $expires) {
            return false;
        }

        return hash_equals($sessionToken, $token);
    }

    /**
     * Validate the CSRF token from POST data.
     * Returns true if valid, false otherwise.
     */
    public static function validateFromPost(): bool
    {
        $token = $_POST['csrf_token'] ?? '';

        return self::validateToken($token);
    }

    /**
     * Generate an HTML hidden input field containing the CSRF token.
     */
    public static function hiddenInput(): string
    {
        $token = self::getToken();

        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Regenerate the CSRF token (call after successful form submission).
     */
    public static function regenerate(): string
    {
        return self::generateToken();
    }
}

