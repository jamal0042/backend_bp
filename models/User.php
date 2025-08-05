<?php
// backend_bp/models/User.php

namespace Models;

use PDO;
use Exception;

class User {
    private $conn;
    private $table_name = "users";

    public function __construct(PDO $db) {
        $this->conn = $db;
    }

    /**
     * Crée un nouvel utilisateur dans la base de données.
     * @param array $data Tableau associatif contenant les données de l'utilisateur.
     * Doit inclure 'name', 'email', 'password_hash', 'role_id'.
     * Peut inclure 'avatar_url', 'phone', 'bio'.
     * @return int|false L'ID du nouvel utilisateur inséré en cas de succès, false en cas d'échec.
     */
    public function create(array $data) {
        // Construction dynamique de la requête SQL pour inclure les champs optionnels
        $columns = ['name', 'email', 'password_hash', 'role_id'];
        $placeholders = [':name', ':email', ':password_hash', ':role_id'];
        $bindValues = [
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password_hash' => $data['password_hash'],
            ':role_id' => $data['role_id']
        ];

        if (isset($data['avatar_url'])) {
            $columns[] = 'avatar_url';
            $placeholders[] = ':avatar_url';
            $bindValues[':avatar_url'] = $data['avatar_url'];
        }
        if (isset($data['phone'])) {
            $columns[] = 'phone';
            $placeholders[] = ':phone';
            $bindValues[':phone'] = $data['phone'];
        }
        if (isset($data['bio'])) {
            $columns[] = 'bio';
            $placeholders[] = ':bio';
            $bindValues[':bio'] = $data['bio'];
        }

        $query = "INSERT INTO " . $this->table_name . " (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";

        $stmt = $this->conn->prepare($query);

        try {
            foreach ($bindValues as $key => &$value) {
                $stmt->bindParam($key, $value);
            }
            
            if ($stmt->execute()) {
                return $this->conn->lastInsertId();
            }
            return false;
        } catch (Exception $e) {
            error_log("Erreur lors de la création de l'utilisateur: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Recherche un utilisateur par son adresse email.
     * @param string $email L'adresse email de l'utilisateur.
     * @return array|false Les données de l'utilisateur sous forme de tableau associatif, ou false si non trouvé.
     */
    public function findByEmail(string $email) {
        $query = "SELECT id, name, email, password_hash, role_id, avatar_url, phone, bio FROM " . $this->table_name . " WHERE email = :email LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: false;
    }

    /**
     * Recherche un utilisateur par son ID.
     * @param int $id L'ID de l'utilisateur.
     * @return array|false Les données de l'utilisateur sous forme de tableau associatif, ou false si non trouvé.
     */
    public function findById(int $id) {
        $query = "SELECT id, name, email, password_hash, role_id, avatar_url, phone, bio FROM " . $this->table_name . " WHERE id = :id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: false;
    }

    /**
     * Met à jour les informations d'un utilisateur.
     * @param int $id L'ID de l'utilisateur à mettre à jour.
     * @param array $data Les données à mettre à jour (clé-valeur).
     * @return bool True en cas de succès, false en cas d'échec.
     */
    public function update(int $id, array $data) {
        if (empty($data)) {
            return true; // Rien à mettre à jour
        }

        $setParts = [];
        $bindValues = [':id' => $id];

        foreach ($data as $key => $value) {
            $setParts[] = "`{$key}` = :{$key}";
            $bindValues[":{$key}"] = $value;
        }

        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $setParts) . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);

        try {
            foreach ($bindValues as $key => &$value) {
                $stmt->bindParam($key, $value);
            }
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Erreur lors de la mise à jour de l'utilisateur (ID: {$id}): " . $e->getMessage());
            return false;
        }
    }
}
