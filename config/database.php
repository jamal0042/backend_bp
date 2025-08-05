<?php
// backend/config/database.php

namespace Config;

use PDO;
use PDOException;

class Database {
    private $host = 'localhost'; // Ou l'IP
    private $db_name = 'boomplan_db';
    private $username = 'root';
    private $password = ''; 
    public $conn;

    public function getConnection() {
        $this->conn = null;

        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); // Active les exceptions PDO
        } catch (PDOException $exception) {
            error_log("Connection error: " . $exception->getMessage()); // Log l'erreur
            throw new Exception("Database connection failed: " . $exception->getMessage(), 500);
        }

        return $this->conn;
    }
}
?>