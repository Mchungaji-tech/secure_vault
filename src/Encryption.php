<?php

namespace App;

class Encryption
{
    private static string $key;
    private static string $cipher = 'aes-256-cbc';

    public static function setKey(string $key): void
    {
        self::$key = hash('sha256', $key, true);
    }

    public static function encrypt(string $data): string
    {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(self::$cipher));
        $encrypted = openssl_encrypt($data, self::$cipher, self::$key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    public static function decrypt(string $data): string
    {
        $data = base64_decode($data);
        $ivLength = openssl_cipher_iv_length(self::$cipher);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        return openssl_decrypt($encrypted, self::$cipher, self::$key, 0, $iv);
    }
}
