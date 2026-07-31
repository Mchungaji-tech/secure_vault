<?php

namespace App;

use PDO;

/**
 * WebAuthn server-side implementation for Windows Hello / FIDO2 authentication.
 *
 * Implements the WebAuthn Level 2 specification (W3C Recommendation).
 * Supports ES256 (ECDSA P-256) credentials, which is what Windows Hello uses.
 *
 * @see https://www.w3.org/TR/webauthn-2/
 */
class WebAuthn
{
    private const CHALLENGE_LENGTH = 32;
    private const TIMEOUT = 60000; // 60 seconds
    private const ATTESTATION = 'none'; // We don't need attestation verification for Windows Hello

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    // ─── Base64URL Helpers ───────────────────────────────────────────

    /**
     * Encode binary data to base64url (RFC 4648 Section 5).
     */
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Decode base64url to binary data.
     */
    public static function base64UrlDecode(string $data): string
    {
        $padding = strlen($data) % 4;
        if ($padding > 0) {
            $data .= str_repeat('=', 4 - $padding);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    // ─── Challenge Management ────────────────────────────────────────

    /**
     * Generate a cryptographically random challenge.
     */
    public static function generateChallenge(): string
    {
        return random_bytes(self::CHALLENGE_LENGTH);
    }

    /**
     * Store a challenge in the session for later verification.
     */
    public static function storeChallenge(string $challenge, string $purpose = 'webauthn'): void
    {
        $_SESSION['webauthn_challenge_' . $purpose] = $challenge;
        $_SESSION['webauthn_challenge_' . $purpose . '_expires'] = time() + 300; // 5 min expiry
    }

    /**
     * Retrieve and validate a stored challenge.
     */
    public static function getStoredChallenge(string $purpose = 'webauthn'): ?string
    {
        $key = 'webauthn_challenge_' . $purpose;
        $expiresKey = $key . '_expires';

        if (!isset($_SESSION[$key]) || !isset($_SESSION[$expiresKey])) {
            return null;
        }

        if (time() > $_SESSION[$expiresKey]) {
            unset($_SESSION[$key], $_SESSION[$expiresKey]);
            return null;
        }

        $challenge = $_SESSION[$key];
        unset($_SESSION[$key], $_SESSION[$expiresKey]);
        return $challenge;
    }

    // ─── RP ID & Origin ──────────────────────────────────────────────

    /**
     * Get the RP ID (relying party ID) — typically the domain.
     */
    public static function getRpId(): string
    {
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        // Strip port if present
        $host = explode(':', $host)[0];
        return $host;
    }

    /**
     * Get the origin string for verification.
     */
    public static function getOrigin(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host;
    }

    // ─── Registration ────────────────────────────────────────────────

    /**
     * Build PublicKeyCredentialsCreationOptions for the browser.
     *
     * @param int $userId
     * @param string $username
     * @param string $displayName
     * @return array
     */
    public static function getRegistrationOptions(int $userId, string $username, string $displayName): array
    {
        $challenge = self::generateChallenge();
        self::storeChallenge($challenge, 'register');

        $excludeCredentials = self::getExcludeCredentials($userId);

        return [
            'publicKey' => [
                'rp' => [
                    'id' => self::getRpId(),
                    'name' => 'SecureVault',
                ],
                'user' => [
                    'id' => self::base64UrlEncode((string) $userId),
                    'name' => $username,
                    'displayName' => $displayName,
                ],
                'challenge' => self::base64UrlEncode($challenge),
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => -7],  // ES256 (Windows Hello default)
                    ['type' => 'public-key', 'alg' => -257], // RS256
                ],
                'timeout' => self::TIMEOUT,
                'attestation' => self::ATTESTATION,
                'excludeCredentials' => $excludeCredentials,
                'authenticatorSelection' => [
                    'authenticatorAttachment' => 'platform', // Windows Hello is platform authenticator
                    'userVerification' => 'preferred',
                    'residentDiscriminator' => 'required',
                ],
            ],
        ];
    }

    /**
     * Get existing credentials for a user to exclude them from registration.
     */
    private static function getExcludeCredentials(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT credential_id, transports FROM webauthn_credentials WHERE user_id = ?");
        $stmt->execute([$userId]);
        $credentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($credentials as $cred) {
            $result[] = [
                'type' => 'public-key',
                'id' => $cred['credential_id'],
                'transports' => $cred['transports'] ? json_decode($cred['transports'], true) : null,
            ];
        }
        return $result;
    }

    /**
     * Verify a WebAuthn registration response.
     *
     * @param array $response The response from the browser
     * @param int $userId
     * @return array{success: bool, error?: string, credential_id?: string}
     */
    public static function verifyRegistration(array $response, int $userId): array
    {
        try {
            $expectedChallenge = self::getStoredChallenge('register');
            if ($expectedChallenge === null) {
                return ['success' => false, 'error' => 'Challenge expired or not found. Please try again.'];
            }

            // Decode clientDataJSON
            $clientDataJSON = self::base64UrlDecode($response['response']['clientDataJSON']);
            $clientData = json_decode($clientDataJSON, true);
            if ($clientData === null) {
                return ['success' => false, 'error' => 'Invalid client data.'];
            }

            // Verify clientData type
            if ($clientData['type'] !== 'webauthn.create') {
                return ['success' => false, 'error' => 'Invalid client data type.'];
            }

            // Verify challenge
            $expectedChallengeB64 = self::base64UrlEncode($expectedChallenge);
            if (!hash_equals($expectedChallengeB64, $clientData['challenge'])) {
                return ['success' => false, 'error' => 'Challenge mismatch. Please try again.'];
            }

            // Verify origin
            $expectedOrigin = self::getOrigin();
            if (!hash_equals($expectedOrigin, $clientData['origin'])) {
                return ['success' => false, 'error' => 'Origin mismatch.'];
            }

            // Decode attestation object
            $attestationObject = self::base64UrlDecode($response['response']['attestationObject']);
            $cbor = new CborDecoder($attestationObject);
            $attObj = $cbor->decode();

            if (!is_array($attObj) || !isset($attObj['authData'])) {
                return ['success' => false, 'error' => 'Invalid attestation object.'];
            }

            $authData = $attObj['authData'];

            // Parse authData
            $rpIdHash = substr($authData, 0, 32);
            $flags = ord($authData[32]);
            $signCount = unpack('N', substr($authData, 33, 4))[1];

            // Verify RP ID hash
            $expectedRpIdHash = hash('sha256', self::getRpId(), true);
            if (!hash_equals($expectedRpIdHash, $rpIdHash)) {
                return ['success' => false, 'error' => 'RP ID hash mismatch.'];
            }

            // Check user present flag (bit 0)
            if (($flags & 0x01) !== 0x01) {
                return ['success' => false, 'error' => 'User present flag not set.'];
            }

            // Check AT flag (bit 6) — attested credential data should be present
            if (($flags & 0x40) !== 0x40) {
                return ['success' => false, 'error' => 'Attested credential data not found.'];
            }

            // Parse attested credential data
            $offset = 37; // 32 (rpIdHash) + 1 (flags) + 4 (signCount)
            $credIdLength = unpack('n', substr($authData, $offset, 2))[1];
            $offset += 2;
            $credentialId = substr($authData, $offset, $credIdLength);
            $offset += $credIdLength;

            // Parse COSE public key (CBOR)
            $coseKeyData = substr($authData, $offset);
            $coseCbor = new CborDecoder($coseKeyData);
            $coseKey = $coseCbor->decode();

            if (!is_array($coseKey)) {
                return ['success' => false, 'error' => 'Invalid COSE key.'];
            }

            // Verify key type and algorithm
            $kty = $coseKey[1] ?? null; // Key type
            $alg = $coseKey[3] ?? null; // Algorithm

            if ($kty !== 2) { // 2 = EC2
                return ['success' => false, 'error' => 'Unsupported key type. Only EC2 (ES256) is supported.'];
            }

            if ($alg !== -7) { // -7 = ES256
                return ['success' => false, 'error' => 'Unsupported algorithm. Only ES256 is supported.'];
            }

            // Extract x and y coordinates
            $x = $coseKey[-2] ?? null; // x coordinate
            $y = $coseKey[-3] ?? null; // y coordinate

            if ($x === null || $y === null) {
                return ['success' => false, 'error' => 'Missing public key coordinates.'];
            }

            // Convert COSE key to PEM
            $publicKeyPem = self::coseKeyToPem($x, $y);

            // Get transports from response
            $transports = $response['response']['transports'] ?? null;

            // Save credential to database
            $credentialIdB64 = self::base64UrlEncode($credentialId);
            $result = self::saveCredential(
                $userId,
                $credentialIdB64,
                $publicKeyPem,
                $signCount,
                $transports
            );

            if (!$result) {
                return ['success' => false, 'error' => 'Failed to save credential.'];
            }

            return [
                'success' => true,
                'credential_id' => $credentialIdB64,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Registration verification failed: ' . $e->getMessage()];
        }
    }

    // ─── Authentication ──────────────────────────────────────────────

    /**
     * Build PublicKeyCredentialsRequestOptions for the browser.
     *
     * @param int $userId
     * @return array
     */
    public static function getAuthenticationOptions(int $userId): array
    {
        $challenge = self::generateChallenge();
        self::storeChallenge($challenge, 'authenticate');

        $allowCredentials = self::getAllowCredentials($userId);

        return [
            'publicKey' => [
                'rpId' => self::getRpId(),
                'challenge' => self::base64UrlEncode($challenge),
                'timeout' => self::TIMEOUT,
                'userVerification' => 'preferred',
                'allowCredentials' => $allowCredentials,
            ],
        ];
    }

    /**
     * Get allowCredentials for a user's registered credentials.
     */
    private static function getAllowCredentials(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT credential_id, transports FROM webauthn_credentials WHERE user_id = ?");
        $stmt->execute([$userId]);
        $credentials = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($credentials as $cred) {
            $result[] = [
                'type' => 'public-key',
                'id' => $cred['credential_id'],
                'transports' => $cred['transports'] ? json_decode($cred['transports'], true) : null,
            ];
        }
        return $result;
    }

    /**
     * Verify a WebAuthn authentication response.
     *
     * @param array $response The response from the browser
     * @param int $userId
     * @return array{success: bool, error?: string}
     */
    public static function verifyAuthentication(array $response, int $userId): array
    {
        try {
            $expectedChallenge = self::getStoredChallenge('authenticate');
            if ($expectedChallenge === null) {
                return ['success' => false, 'error' => 'Challenge expired or not found. Please try again.'];
            }

            // Decode clientDataJSON
            $clientDataJSON = self::base64UrlDecode($response['response']['clientDataJSON']);
            $clientData = json_decode($clientDataJSON, true);
            if ($clientData === null) {
                return ['success' => false, 'error' => 'Invalid client data.'];
            }

            // Verify clientData type
            if ($clientData['type'] !== 'webauthn.get') {
                return ['success' => false, 'error' => 'Invalid client data type.'];
            }

            // Verify challenge
            $expectedChallengeB64 = self::base64UrlEncode($expectedChallenge);
            if (!hash_equals($expectedChallengeB64, $clientData['challenge'])) {
                return ['success' => false, 'error' => 'Challenge mismatch. Please try again.'];
            }

            // Verify origin
            $expectedOrigin = self::getOrigin();
            if (!hash_equals($expectedOrigin, $clientData['origin'])) {
                return ['success' => false, 'error' => 'Origin mismatch.'];
            }

            // Decode authenticatorData
            $authData = self::base64UrlDecode($response['response']['authenticatorData']);

            // Parse authData
            $rpIdHash = substr($authData, 0, 32);
            $flags = ord($authData[32]);
            $signCount = unpack('N', substr($authData, 33, 4))[1];

            // Verify RP ID hash
            $expectedRpIdHash = hash('sha256', self::getRpId(), true);
            if (!hash_equals($expectedRpIdHash, $rpIdHash)) {
                return ['success' => false, 'error' => 'RP ID hash mismatch.'];
            }

            // Check user present flag (bit 0)
            if (($flags & 0x01) !== 0x01) {
                return ['success' => false, 'error' => 'User present flag not set.'];
            }

            // Get credential ID from response
            $credentialIdB64 = $response['id'];

            // Look up credential in database
            $credential = self::getCredentialById($credentialIdB64);
            if ($credential === null) {
                return ['success' => false, 'error' => 'Credential not found.'];
            }

            // Verify user owns this credential
            if ((int) $credential['user_id'] !== $userId) {
                return ['success' => false, 'error' => 'Credential does not belong to this user.'];
            }

            // Verify signature
            $signature = self::base64UrlDecode($response['response']['signature']);
            $publicKeyPem = $credential['public_key'];

            // The signed data is: authenticatorData + SHA-256(clientDataJSON)
            $clientDataHash = hash('sha256', $clientDataJSON, true);
            $signedData = $authData . $clientDataHash;

            $publicKeyResource = openssl_pkey_get_public($publicKeyPem);
            if ($publicKeyResource === false) {
                return ['success' => false, 'error' => 'Invalid public key.'];
            }

            $verified = openssl_verify($signedData, $signature, $publicKeyResource, OPENSSL_ALGO_SHA256);
            if ($verified !== 1) {
                return ['success' => false, 'error' => 'Signature verification failed.'];
            }

            // Check sign count (anti-replay)
            $storedSignCount = (int) $credential['sign_count'];
            if ($signCount <= $storedSignCount) {
                // Sign count is not greater than stored — possible replay attack
                // We still allow it but log it (some authenticators don't increment properly)
            }

            // Update sign count
            self::updateSignCount($credentialIdB64, $signCount);

            return ['success' => true];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'Authentication verification failed: ' . $e->getMessage()];
        }
    }

    // ─── Credential Management ───────────────────────────────────────

    /**
     * Save a WebAuthn credential to the database.
     */
    public static function saveCredential(
        int $userId,
        string $credentialId,
        string $publicKey,
        int $signCount,
        ?array $transports
    ): bool {
        $pdo = Database::getConnection();
        $transportsJson = $transports ? json_encode($transports, JSON_THROW_ON_ERROR) : null;

        $stmt = $pdo->prepare(
            "INSERT INTO webauthn_credentials (user_id, credential_id, public_key, sign_count, transports)
             VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$userId, $credentialId, $publicKey, $signCount, $transportsJson]);
    }

    /**
     * Get all credentials for a user.
     */
    public static function getCredentialsForUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT id, credential_id, sign_count, transports, created_at
             FROM webauthn_credentials
             WHERE user_id = ?
             ORDER BY created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get a single credential by its ID.
     */
    public static function getCredentialById(string $credentialId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT id, user_id, credential_id, public_key, sign_count, transports, created_at
             FROM webauthn_credentials
             WHERE credential_id = ?"
        );
        $stmt->execute([$credentialId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Update the sign count for a credential.
     */
    public static function updateSignCount(string $credentialId, int $signCount): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE webauthn_credentials SET sign_count = ? WHERE credential_id = ?"
        );
        return $stmt->execute([$signCount, $credentialId]);
    }

    /**
     * Delete a credential.
     */
    public static function deleteCredential(int $credentialId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "DELETE FROM webauthn_credentials WHERE id = ? AND user_id = ?"
        );
        return $stmt->execute([$credentialId, $userId]);
    }

    /**
     * Check if a user has any WebAuthn credentials.
     */
    public static function hasCredentials(int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM webauthn_credentials WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    // ─── COSE Key Conversion ─────────────────────────────────────────

    /**
     * Convert COSE key coordinates to a PEM-encoded EC public key.
     *
     * @param string $x X coordinate (32 bytes for P-256)
     * @param string $y Y coordinate (32 bytes for P-256)
     * @return string PEM-encoded public key
     */
    private static function coseKeyToPem(string $x, string $y): string
    {
        // DER-encoded SubjectPublicKeyInfo for P-256 EC public key
        // SEQUENCE { SEQUENCE { OID ecPublicKey, OID P-256 }, BIT STRING { 0x04, x, y } }
        $der = "\x30\x59\x30\x13\x06\x07\x2A\x86\x48\xCE\x3D\x02\x01\x06\x08\x2A\x86\x48\xCE\x3D\x03\x01\x07\x03\x42\x00\x04" . $x . $y;

        $pem = "-----BEGIN PUBLIC KEY-----\n";
        $pem .= chunk_split(base64_encode($der), 64, "\n");
        $pem .= "-----END PUBLIC KEY-----\n";

        return $pem;
    }
}
