<?php
// backend/models/Order.php

namespace Models;

use PDO;

class Order extends Model {
protected $table_name = 'orders';

public function __construct($db) {
    parent::__construct($db);
}

// Récupérer les commandes d'un utilisateur avec les détails des billets et de l'événement
public function findUserOrdersWithDetails($userId) {
    $query = "SELECT o.*, e.title as event_title, e.image_url as event_image_url
                FROM " . $this->table_name . " o
                JOIN events e ON o.event_id = e.id
                WHERE o.user_id = :user_id
                ORDER BY o.order_datetime DESC";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':user_id', $userId);
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les order_tickets pour chaque commande
    foreach ($orders as &$order) {
        $orderTicketModel = new OrderTicket($this->conn);
        $order['order_tickets'] = $orderTicketModel->findByOrderIdWithTicketDetails($order['id']);
    }
    return $orders;
}

// Récupérer une commande spécifique avec les détails des billets et de l'événement
public function findOrderByIdWithDetails($orderId) {
    $query = "SELECT o.*, e.title as event_title, e.image_url as event_image_url, u.name as user_name, u.email as user_email
                FROM " . $this->table_name . " o
                JOIN events e ON o.event_id = e.id
                JOIN users u ON o.user_id = u.id
                WHERE o.id = :order_id LIMIT 0,1";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':order_id', $orderId);
    $stmt->execute();
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $orderTicketModel = new OrderTicket($this->conn);
        $order['order_tickets'] = $orderTicketModel->findByOrderIdWithTicketDetails($order['id']);
    }
    return $order;
}
}
?>