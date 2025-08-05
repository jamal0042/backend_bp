<?php
// backend_bp/utils/JWTHandler.php

namespace Utils;

use Config\JWT; // Importe VOTRE classe JWT personnalisée (celle dans config/JWT.php)
use Exception;

class JWTHandler {
    // Définition des constantes JWT directement ici, car JWTConfig.php n'existe pas
    // CHANGEZ LA CLÉ SECRÈTE POUR UNE CHAÎNE FORTE ET ALÉATOIRE EN PRODUCTION !
    public const SECRET_KEY = "votre_super_secret_key_pour_jwt_boomplan_2025_unique_et_forte"; 
    public const EXPIRATION_TIME = 3600 * 24; // 24 heures en secondes
    public const ISSUER = "boomplan.com";
    public const AUDIENCE = "boomplan_frontend";
    public const ALGORITHM = "HS256";

    public static function encode($data) {
        $issuedAt = time();
        $expirationTime = $issuedAt + self::EXPIRATION_TIME; 

        $payload = array(
            'iat' => $issuedAt, // Issued at: quand le token a été émis
            'exp' => $expirationTime, // Expiration time
            'iss' => self::ISSUER, // Émetteur
            'aud' => self::AUDIENCE, // Audience
            'data' => $data // Contient l'ID utilisateur et le rôle
        );

        // Utilise votre classe Config\JWT pour l'encodage
        return JWT::encode($payload, self::SECRET_KEY, self::ALGORITHM);
    }

    public static function decode($jwt) {
        try {
            // Utilise votre classe Config\JWT pour le décodage
            // La méthode decode de Config\JWT prend la clé et un tableau d'algorithmes
            $decodedPayload = JWT::decode($jwt, self::SECRET_KEY, [self::ALGORITHM]);

            if ($decodedPayload === null) {
                // Le jeton est malformé ou la signature est invalide
                throw new Exception('Jeton invalide.');
            }

            // Le payload décodé est un tableau (selon votre implémentation de Config\JWT::decode)
            // Vérifier l'expiration si votre classe JWT ne le fait pas explicitement
            if (isset($decodedPayload['exp']) && $decodedPayload['exp'] < time()) {
                throw new Exception('Jeton expiré.');
            }

            // Retourne uniquement la partie 'data' qui contient l'ID utilisateur et le rôle
            return $decodedPayload['data'] ?? null;

        } catch (Exception $e) {
            // Gérer les erreurs de décodage (token invalide, expiré, etc.)
            error_log("JWT Decode Error: " . $e->getMessage());
            return null;
        }
    }
}
