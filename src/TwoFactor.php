<?php

namespace App;

class TwoFactor
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $length = 32): string
    {
        $alphabetLength = strlen(self::BASE32_ALPHABET) - 1;
        $secret = '';

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $alphabetLength)];
        }

        return $secret;
    }

    public static function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalizedCode = preg_replace('/\D+/', '', $code ?? '');
        if ($normalizedCode === null || strlen($normalizedCode) !== 6) {
            return false;
        }

        $time = $timestamp ?? time();
        $counter = (int) floor($time / 30);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals(self::generateCode($secret, $counter + $offset), $normalizedCode)) {
                return true;
            }
        }

        return false;
    }

    public static function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(substr(bin2hex(random_bytes(4)), 0, 4)) . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 4));
        }

        return $codes;
    }

    public static function hashRecoveryCodes(array $codes): array
    {
        return array_map(
            static fn (string $code): string => password_hash($code, PASSWORD_DEFAULT),
            $codes
        );
    }

    public static function verifyRecoveryCode(string $candidate, array $hashes): ?int
    {
        $normalizedCandidate = strtoupper(trim($candidate));

        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && password_verify($normalizedCandidate, $hash)) {
                return $index;
            }
        }

        return null;
    }

    public static function formatSecret(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    public static function buildOtpAuthUri(string $issuer, string $account, string $secret): string
    {
        $label = rawurlencode($issuer . ':' . $account);

        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $label,
            rawurlencode($secret),
            rawurlencode($issuer)
        );
    }

    private static function generateCode(string $secret, int $counter): string
    {
        $binarySecret = self::base32Decode($secret);
        $binaryCounter = pack('N2', 0, $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $binarySecret, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $chunk = substr($hash, $offset, 4);
        $value = unpack('N', $chunk)[1] & 0x7FFFFFFF;

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        if ($secret === '') {
            return '';
        }

        $binary = '';
        $buffer = 0;
        $bitsLeft = 0;
        $alphabet = array_flip(str_split(self::BASE32_ALPHABET));

        foreach (str_split($secret) as $character) {
            if (!isset($alphabet[$character])) {
                continue;
            }

            $buffer = ($buffer << 5) | $alphabet[$character];
            $bitsLeft += 5;

            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $binary .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $binary;
    }
}

