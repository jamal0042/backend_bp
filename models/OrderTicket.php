<?php
// backend/models/OrderTicket.php

namespace Models;

use PDO;

class OrderTicket extends Model {
protected $table_name = 'order_tickets';

public function __construct($db) {
    parent::__construct($db);
}

// Récupérer les billets d'une commande avec les détails du type de billet
public function findByOrderIdWithTicketDetails($orderId) {
    $query = "SELECT ot.*, t.type as ticket_type_name, t.price as ticket_price_per_unit
                FROM " . $this->table_name . " ot
                JOIN tickets t ON ot.ticket_id = t.id
                WHERE ot.order_id = :order_id";
    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':order_id', $orderId);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
}
?>