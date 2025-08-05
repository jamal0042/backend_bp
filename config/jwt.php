<?php
// backend_bp/config/JWT.php

namespace Config;

class JWT {
    public static function encode(array $payload, string $key, string $algo = 'HS256'): string {
        $header = json_encode(['typ' => 'JWT', 'alg' => $algo]);
        $payload = json_encode($payload);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $key, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public static function decode(string $jwt, string $key, array $allowedAlgs = ['HS256']): ?array {
        error_log("DEBUG JWT DECODE: Tentative de décodage du JWT: " . $jwt);
        error_log("DEBUG JWT DECODE: Clé utilisée (hachée pour sécurité): " . sha1($key)); // Ne loguez jamais la clé en clair en production!

        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            error_log("DEBUG JWT DECODE: Jeton malformé - nombre de parties incorrect (" . count($parts) . ").");
            return null; // JWT malformé
        }

        list($base64UrlHeader, $base64UrlPayload, $base64UrlSignature) = $parts;

        $header = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64UrlHeader)), true);
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $base64UrlPayload)), true);

        if (!isset($header['alg']) || !in_array($header['alg'], $allowedAlgs)) {
            error_log("DEBUG JWT DECODE: Algorithme non autorisé ou manquant. Alg: " . ($header['alg'] ?? 'N/A') . ", Autorisés: " . implode(', ', $allowedAlgs));
            return null; // Algorithme non autorisé ou manquant
        }

        // Vérification de l'expiration du token
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            error_log("DEBUG JWT DECODE: Jeton expiré. Expiration: " . date('Y-m-d H:i:s', $payload['exp']) . ", Actuel: " . date('Y-m-d H:i:s', time()));
            return null; // Jeton expiré
        }

        $signature = base64_decode(str_replace(['-', '_'], ['+', '/'], $base64UrlSignature));
        $expectedSignature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $key, true);

        if (!hash_equals($signature, $expectedSignature)) {
            error_log("DEBUG JWT DECODE: Signature invalide. Les signatures ne correspondent pas.");
            // Pour un débogage très avancé, vous pourriez comparer les deux signatures hachées ici
            // error_log("DEBUG JWT DECODE: Signature reçue (hachée): " . sha1($signature));
            // error_log("DEBUG JWT DECODE: Signature attendue (hachée): " . sha1($expectedSignature));
            return null; // Signature invalide
        }

        error_log("DEBUG JWT DECODE: Jeton décodé et validé avec succès.");
        return $payload;
    }
}
