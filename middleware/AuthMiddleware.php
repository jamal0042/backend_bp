<?php
// backend_bp/middleware/AuthMiddleware.php

namespace Middleware;

use Utils\Response;
use Utils\JWTHandler; // Importe votre JWTHandler
use Models\User; // Pour récupérer les détails de l'utilisateur
use Exception;

class AuthMiddleware {
    private $db;
    private $userModel;

    public function __construct($db) {
        $this->db = $db;
        $this->userModel = new User($db);
    }

    public function authenticate() {
        // Obtenir l'en-tête Authorization
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;

        if (!$authHeader) {
            error_log("DEBUG AUTH: Jeton d'authentification manquant dans les en-têtes.");
            Response::error('Jeton d\'authentification manquant.', 401);
        }

        // Extraire le jeton Bearer
        if (!str_starts_with($authHeader, 'Bearer ')) {
            error_log("DEBUG AUTH: Format de jeton invalide (ne commence pas par 'Bearer '). Header: " . $authHeader);
            Response::error('Format de jeton invalide.', 401);
        }
        
        $jwt = substr($authHeader, 7); // Récupère la chaîne après "Bearer "

        if (empty($jwt)) {
            error_log("DEBUG AUTH: Jeton JWT est vide après extraction.");
            Response::error('Jeton d\'authentification manquant après extraction.', 401);
        }

        try {
            error_log("DEBUG AUTH: Tentative de décodage du jeton JWT: " . $jwt);
            $decodedData = JWTHandler::decode($jwt);

            if ($decodedData === null) {
                // JWTHandler::decode retourne null si le jeton est invalide ou expiré
                error_log("DEBUG AUTH: JWTHandler::decode a retourné NULL. Jeton invalide ou expiré.");
                Response::error('Accès non autorisé: Jeton invalide ou expiré.', 401);
            }

            // Le payload contient les données de l'utilisateur (id, email, role_id, etc.)
            $userId = $decodedData['id'];

            // Récupérer les informations complètes de l'utilisateur depuis la base de données
            $user = $this->userModel->findById($userId);

            if (!$user) {
                error_log("DEBUG AUTH: Utilisateur non trouvé dans la base de données pour l'ID: " . $userId);
                Response::error('Utilisateur non trouvé.', 401);
            }

            // Ajouter le nom du rôle à l'objet utilisateur pour une utilisation facile
            $roleModel = new \Models\Role($this->db); // Instancier le modèle Role
            $role = $roleModel->findById($user['role_id']);
            $user['role_name'] = $role ? $role['name'] : 'user';

            // Stocker les informations de l'utilisateur dans une variable globale
            // pour les rendre accessibles aux contrôleurs
            $GLOBALS['authenticatedUser'] = $user;
            error_log("DEBUG AUTH: Authentification réussie pour l'utilisateur ID: " . $userId);

            // Si tout est bon, le script continue son exécution
        } catch (Exception $e) {
            // Loguer l'erreur pour le débogage
            error_log("Authentication Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
            Response::error('Erreur d\'authentification: ' . $e->getMessage(), 401);
        }
    }
}
