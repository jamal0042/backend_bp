<?php
// backend/models/Model.php

namespace Models;

use PDO;
use Exception;

class Model {
    protected $conn;
    protected $table_name;
    protected $primary_key = 'id';

    public function __construct($db) {
        $this->conn = $db;
    }

    // Méthode générique pour trouver un enregistrement par ID
    public function findById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE " . $this->primary_key . " = :id LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Méthode générique pour trouver tous les enregistrements
    public function findAll($conditions = [], $orderBy = '') {
        $query = "SELECT * FROM " . $this->table_name;
        $params = [];

        if (!empty($conditions)) {
            $query .= " WHERE ";
            $clauses = [];
            foreach ($conditions as $key => $value) {
                $clauses[] = "$key = :$key";
                $params[":$key"] = $value;
            }
            $query .= implode(' AND ', $clauses);
        }

        if (!empty($orderBy)) {
            $query .= " ORDER BY " . $orderBy;
        }

        $stmt = $this->conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Méthode générique pour créer un enregistrement
    public function create($data) {
        $fields = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        $query = "INSERT INTO " . $this->table_name . " (" . $fields . ") VALUES (" . $placeholders . ")";
        $stmt = $this->conn->prepare($query);

        foreach ($data as $key => &$value) {
            $stmt->bindParam(':' . $key, $value);
        }

        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        throw new Exception("Failed to create record in " . $this->table_name);
    }

    // Méthode générique pour mettre à jour un enregistrement
    public function update($id, $data) {
        $setClauses = [];
        $params = [':id' => $id];
        foreach ($data as $key => $value) {
            $setClauses[] = "$key = :$key";
            $params[":$key"] = $value;
        }
        $query = "UPDATE " . $this->table_name . " SET " . implode(', ', $setClauses) . " WHERE " . $this->primary_key . " = :id";
        $stmt = $this->conn->prepare($query);

        if ($stmt->execute($params)) {
            return $stmt->rowCount();
        }
        throw new Exception("Failed to update record in " . $this->table_name);
    }

    // Méthode générique pour supprimer un enregistrement
    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE " . $this->primary_key . " = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);

        if ($stmt->execute()) {
            return $stmt->rowCount();
        }
        throw new Exception("Failed to delete record from " . $this->table_name);
    }

    // Méthode pour trouver par une colonne spécifique
    public function findBy($column, $value) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE " . $column . " = :value LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':value', $value);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>