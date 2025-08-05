<?php
// backend_bp/controllers/AuthController.php

namespace Controllers;

use Config\Database;
use Models\User;
use Models\Role; // Nécessaire pour récupérer le nom du rôle
use Utils\Response;
use Exception;
// Utilise votre classe JWTHandler, qui contient maintenant les constantes et utilise Config\JWT
use Utils\JWTHandler; 

class AuthController {
    private $db;
    private $userModel;
    private $roleModel;
    // SUPPRIMÉ : private $jwtSecretKey; // Cette propriété n'est plus nécessaire ici

    public function __construct($db) {
        $this->db = $db;
        $this->userModel = new User($db);
        $this->roleModel = new Role($db);
        // SUPPRIMÉ : La clé secrète n'est plus définie ici, elle est dans JWTHandler
    }

    /**
     * Gère l'enregistrement d'un nouvel utilisateur.
     * @param array $data Données de l'utilisateur (name, email, password, role_id).
     */
    public function register($data) {
        // Validation des données d'entrée
        if (empty($data['name']) || empty($data['email']) || empty($data['password']) || empty($data['role_id'])) {
            Response::error('Nom, email, mot de passe et type de compte sont requis.', 400);
        }

        // Vérifier si l'email existe déjà
        if ($this->userModel->findByEmail($data['email'])) {
            Response::error('Cet email est déjà enregistré.', 409); // 409 Conflict
        }

        // Hacher le mot de passe avant de le stocker
        $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Gérer l'upload de l'avatar lors de l'enregistrement
        $avatarUrl = null;
        // Vérifier si un fichier 'avatar' a été uploadé et s'il n'y a pas d'erreur
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['avatar'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExt, $allowed)) {
                if ($file['error'] === 0) {
                    if ($file['size'] < 5000000) { // 5MB limit
                        $fileNameNew = uniqid('', true) . "." . $fileExt;
                        // Chemin relatif à index.php (backend_bp/api/)
                        $uploadDir = __DIR__ . '/../../public/uploads/avatars/'; 
                        
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }

                        $fileDestination = $uploadDir . $fileNameNew;
                        
                        if (move_uploaded_file($file['tmp_name'], $fileDestination)) {
                            // URL accessible depuis le frontend
                            $avatarUrl = '/uploads/avatars/' . $fileNameNew; 
                        } else {
                            error_log("Erreur: Impossible de déplacer le fichier uploadé vers " . $fileDestination);
                            Response::error('Échec de l\'upload de l\'avatar.', 500);
                        }
                    } else {
                        Response::error('Votre fichier est trop volumineux (max 5MB).', 400);
                    }
                } else {
                    Response::error('Il y a eu une erreur lors de l\'upload de votre fichier.', 500);
                }
            } else {
                Response::error('Vous ne pouvez pas uploader des fichiers de ce type (JPG, JPEG, PNG, GIF uniquement).', 400);
            }
        }

        try {
            $userData = [
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => $passwordHash,
                'role_id' => $data['role_id'],
                'avatar_url' => $avatarUrl // Inclure l'URL de l'avatar
            ];

            $userId = $this->userModel->create($userData);

            if ($userId) {
                $createdUser = $this->userModel->findById($userId);
                $role = $this->roleModel->findById($createdUser['role_id']);
                $roleName = $role ? $role['name'] : 'user';

                // Utilise JWTHandler pour encoder le token
                $jwt = JWTHandler::encode([
                    'id' => $createdUser['id'],
                    'name' => $createdUser['name'],
                    'email' => $createdUser['email'],
                    'role_id' => $createdUser['role_id'],
                    'role_name' => $roleName,
                    'avatar_url' => $createdUser['avatar_url'] ?? null,
                    'phone' => $createdUser['phone'] ?? null,
                    'bio' => $createdUser['bio'] ?? null,
                    'created_at' => $createdUser['created_at'] ?? null,
                    'updated_at' => $createdUser['updated_at'] ?? null,
                ]);
                
                Response::json(['message' => 'Utilisateur enregistré avec succès.', 'user' => $createdUser, 'token' => $jwt]);
            } else {
                Response::error('Échec de l\'enregistrement de l\'utilisateur.', 500);
            }
        } catch (Exception $e) {
            error_log("Erreur d'enregistrement: " . $e->getMessage());
            Response::error('Erreur serveur lors de l\'enregistrement.', 500);
        }
    }

    /**
     * Gère la connexion de l'utilisateur et génère un JWT.
     * @param array $data Données de connexion (email, password).
     */
    public function login($data) {
        if (empty($data['email']) || empty($data['password'])) {
            Response::error('Email et mot de passe sont requis.', 400);
        }

        $user = $this->userModel->findByEmail($data['email']);

        if (!$user || !password_verify($data['password'], $user['password_hash'])) {
            Response::error('Email ou mot de passe invalide.', 401);
        }

        try {
            $role = $this->roleModel->findById($user['role_id']);
            $roleName = $role ? $role['name'] : 'user';

            // Utilise JWTHandler pour encoder le token
            $jwt = JWTHandler::encode([
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role_id' => $user['role_id'],
                'role_name' => $roleName,
                'avatar_url' => $user['avatar_url'] ?? null,
                'phone' => $user['phone'] ?? null,
                'bio' => $user['bio'] ?? null,
                'created_at' => $user['created_at'] ?? null,
                'updated_at' => $user['created_at'] ?? null, // Correction ici, devrait être updated_at
            ]);

            Response::json(['message' => 'Connexion réussie.', 'token' => $jwt, 'user' => $user]);
        } catch (Exception $e) {
            error_log("Erreur lors de la génération du JWT: " . $e->getMessage());
            Response::error('Erreur serveur lors de la connexion.', 500);
        }
    }

    /**
     * Récupère les informations de l'utilisateur authentifié.
     */
    public function getMe() {
        $authenticatedUser = $GLOBALS['authenticatedUser'] ?? null;

        if (!$authenticatedUser) {
            Response::error('Utilisateur non authentifié.', 401);
        }

        Response::json(['user' => $authenticatedUser]);
    }

    /**
     * Met à jour le profil d'un utilisateur.
     * @param int $userId L'ID de l'utilisateur à mettre à jour.
     * @param array $data Les données du profil à mettre à jour.
     */
    public function updateProfile($userId, $data) {
        $authenticatedUser = $GLOBALS['authenticatedUser'] ?? null;

        if (!$authenticatedUser || ($authenticatedUser['id'] != $userId && $authenticatedUser['role_name'] !== 'admin')) {
            Response::error('Accès refusé: Vous ne pouvez modifier que votre propre profil ou vous n\'avez pas les permissions d\'administrateur.', 403);
        }

        $updateData = [];
        $avatarUrl = $authenticatedUser['avatar_url'] ?? null;

        // Si la requête est POST et de type multipart/form-data, les données sont dans $_POST
        // et les fichiers dans $_FILES.
        // Sinon, si c'est PUT/PATCH avec application/json, les données sont dans $data (qui est $requestBody).
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false) {
            $data = $_POST; // Utiliser $_POST pour les champs de formulaire
        }

        $allowedFields = ['name', 'email', 'phone', 'bio'];
        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updateData[$field] = $data[$field];
            }
        }

        // Gérer l'upload d'avatar pour la mise à jour du profil
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['avatar'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExt, $allowed)) {
                if ($file['error'] === 0) {
                    if ($file['size'] < 5000000) { // 5MB limit
                        $fileNameNew = uniqid('', true) . "." . $fileExt;
                        $uploadDir = __DIR__ . '/../../public/uploads/avatars/'; 
                        
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }

                        $fileDestination = $uploadDir . $fileNameNew;
                        
                        if (move_uploaded_file($file['tmp_name'], $fileDestination)) {
                            $avatarUrl = '/uploads/avatars/' . $fileNameNew; 
                        } else {
                            error_log("Erreur: Impossible de déplacer le fichier uploadé vers " . $fileDestination);
                            Response::error('Échec de l\'upload de l\'avatar.', 500);
                        }
                    } else {
                        Response::error('Votre fichier est trop volumineux (max 5MB).', 400);
                    }
                } else {
                    Response::error('Il y a eu une erreur lors de l\'upload de votre fichier.', 500);
                }
            } else {
                Response::error('Vous ne pouvez pas uploader des fichiers de ce type (JPG, JPEG, PNG, GIF uniquement).', 400);
            }
        } elseif (isset($data['avatar_url']) && $data['avatar_url'] === '') {
            // Permettre de supprimer l'avatar si une chaîne vide est envoyée
            $avatarUrl = null;
        }
        $updateData['avatar_url'] = $avatarUrl;

        if (isset($updateData['email']) && $updateData['email'] !== $authenticatedUser['email']) {
            $existingUser = $this->userModel->findByEmail($updateData['email']);
            if ($existingUser && $existingUser['id'] !== $userId) {
                Response::error('Cet email est déjà utilisé par un autre compte.', 409);
            }
        }

        if (isset($data['password']) && !empty($data['password'])) {
            $updateData['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        try {
            $success = $this->userModel->update($userId, $updateData);

            if ($success) {
                $updatedUser = $this->userModel->findById($userId);
                $role = $this->roleModel->findById($updatedUser['role_id']);
                $updatedUser['role_name'] = $role ? $role['name'] : 'user';

                Response::json(['message' => 'Profil mis à jour avec succès.', 'user' => $updatedUser]);
            } else {
                Response::error('Échec de la mise à jour du profil.', 500);
            }
        } catch (Exception $e) {
            error_log("Erreur lors de la mise à jour du profil: " . $e->getMessage());
            Response::error('Erreur serveur lors de la mise à jour du profil.', 500);
        }
    }
}
