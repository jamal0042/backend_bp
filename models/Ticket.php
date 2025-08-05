<?php
// backend/models/Ticket.php

namespace Models;

use PDO;

class Ticket extends Model {
    protected $table_name = 'tickets';

    public function __construct($db) {
        parent::__construct($db);
    }

    // Méthode pour ajouter plusieurs tickets (pour la création d'événement)
    public function createMultiple($ticketsData) {
        if (empty($ticketsData)) {
            return true;
        }

        $values = [];
        $placeholders = [];
        $fields = array_keys($ticketsData[0]); // Assumons que tous les objets ont les mêmes clés

        foreach ($ticketsData as $ticket) {
            $currentPlaceholders = [];
            foreach ($fields as $field) {
                $currentPlaceholders[] = '?';
                $values[] = $ticket[$field];
            }
            $placeholders[] = '(' . implode(',', $currentPlaceholders) . ')';
        }

        $query = "INSERT INTO " . $this->table_name . " (" . implode(', ', $fields) . ") VALUES " . implode(', ', $placeholders);
        $stmt = $this->conn->prepare($query);

        if ($stmt->execute($values)) {
            return true;
        }
        throw new Exception("Failed to create multiple tickets.");
    }

    // Supprimer tous les tickets pour un événement donné
    public function deleteByEventId($eventId) {
        $query = "DELETE FROM " . $this->table_name . " WHERE event_id = :event_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':event_id', $eventId);
        if ($stmt->execute()) {
            return $stmt->rowCount();
        }
        throw new Exception("Failed to delete tickets for event ID " . $eventId);
    }
}
?>