<?php
// backend/controllers/OrderController.php

namespace Controllers;

use Config\Database;
use Models\Order;
use Models\OrderTicket;
use Models\Ticket;
use Models\Event;
use Utils\Response;
use Exception;

class OrderController {
    private $db;
    private $orderModel;
    private $orderTicketModel;
    private $ticketModel;
    private $eventModel;

    public function __construct($db) {
        $this->db = $db;
        $this->orderModel = new Order($db);
        $this->orderTicketModel = new OrderTicket($db);
        $this->ticketModel = new Ticket($db);
        $this->eventModel = new Event($db);
    }

    public function createOrder($data) {
        $userId = $GLOBALS['authenticatedUser']['id'];

        if (empty($data['event_id']) || empty($data['tickets']) || !is_array($data['tickets']) || empty($data['total_amount'])) {
            Response::error('Les détails de la commande (ID événement, billets, montant total) sont requis.', 400);
        }

        $eventId = $data['event_id'];
        $ticketsData = $data['tickets'];
        $totalAmount = $data['total_amount'];
        $paymentMethod = $data['payment_method'] ?? 'Stripe'; // Valeur par défaut

        try {
            $this->db->beginTransaction(); // Démarre une transaction

            // 1. Créer la commande
            $orderId = $this->orderModel->create([
                'user_id' => $userId,
                'event_id' => $eventId,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
                'status' => 'paid' // Supposons que le paiement est réussi pour la démo
            ]);

            // 2. Ajouter les billets à la commande et vérifier le stock
            foreach ($ticketsData as $item) {
                $ticketType = $this->ticketModel->findById($item['ticketId']);

                if (!$ticketType) {
                    throw new Exception("Type de billet avec l'ID " . $item['ticketId'] . " non trouvé.");
                }

                $availableQuantity = $ticketType['quantity_total'] - $ticketType['quantity_sold'];
                if ($item['quantity'] > $availableQuantity) {
                    throw new Exception("Quantité insuffisante pour le billet " . $ticketType['type'] . ". Reste " . $availableQuantity . ".");
                }

                $this->orderTicketModel->create([
                    'order_id' => $orderId,
                    'ticket_id' => $item['ticketId'],
                    'quantity' => $item['quantity'],
                    'ticket_code' => 'BOOM-' . $orderId . '-' . $item['ticketId'] . '-' . uniqid() // Générer un code unique
                ]);
                // Le trigger MySQL gérera la décrémentation de quantity_sold
            }

            $this->db->commit(); // Valide la transaction

            $createdOrder = $this->orderModel->findOrderByIdWithDetails($orderId);
            Response::json(['message' => 'Commande passée avec succès', 'order' => $createdOrder], 201);

        } catch (Exception $e) {
            $this->db->rollBack(); // Annule la transaction en cas d'erreur
            Response::error('Échec de la commande: ' . $e->getMessage(), 400);
        }
    }

    public function getUserOrders() {
        $userId = $GLOBALS['authenticatedUser']['id'];
        try {
            $orders = $this->orderModel->findUserOrdersWithDetails($userId);
            Response::json(['orders' => $orders]);
        } catch (Exception $e) {
            Response::error('Erreur lors de la récupération des commandes: ' . $e->getMessage(), 500);
        }
    }

    public function getOrderById($id) {
        $userId = $GLOBALS['authenticatedUser']['id'];
        $userRoleName = $GLOBALS['authenticatedUser']['role_name'];

        try {
            $order = $this->orderModel->findOrderByIdWithDetails($id);

            if (!$order) {
                Response::error('Commande non trouvée.', 404);
            }

            // Vérifier l'autorisation
            if ($order['user_id'] !== $userId && $userRoleName !== 'admin') {
                Response::error('Accès refusé: Vous n\'êtes pas autorisé à voir cette commande.', 403);
            }

            Response::json(['order' => $order]);
        } catch (Exception $e) {
            Response::error('Erreur lors de la récupération de la commande: ' . $e->getMessage(), 500);
        }
    }
}
?>