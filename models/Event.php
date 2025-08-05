<?php
// backend/models/Event.php

namespace Models;

use PDO;

class Event extends Model {
protected $table_name = 'events';

public function __construct($db) {
    parent::__construct($db);
}

// Obtenir tous les événements avec leurs catégories, organisateurs et tickets
public function findAllPublishedEvents() {
    $query = "SELECT e.*, c.name as category_name, u.name as organizer_name, u.email as organizer_email
                FROM " . $this->table_name . " e
                LEFT JOIN event_categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.organizer_id = u.id
                WHERE e.is_public = TRUE AND e.status = 'published'
                ORDER BY e.start_datetime ASC";
    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les tickets pour chaque événement
    foreach ($events as &$event) {
        $ticketModel = new Ticket($this->conn);
        $event['tickets'] = $ticketModel->findAll(['event_id' => $event['id']]);
    }
    return $events;
}

// Obtenir un événement par ID avec ses catégories, organisateurs et tickets
public function findEventByIdWithDetails($id) {
    $query = "SELECT e.*, c.name as category_name, u.name as organizer_name, u.email as organizer_email
                FROM " . $this->table_name . " e
                LEFT JOIN event_categories c ON e.category_id = c.id
                LEFT JOIN users u ON e.organizer_id = u.id
                WHERE e.id = :id LIMIT 0,1";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($event) {
        $ticketModel = new Ticket($this->conn);
        $event['tickets'] = $ticketModel->findAll(['event_id' => $event['id']]);
    }
    return $event;
}
}
?>