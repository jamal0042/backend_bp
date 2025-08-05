<?php
// backend/controllers/EventController.php

namespace Controllers;

use Config\Database;
use Models\Event;
use Models\Ticket; // Assurez-vous que ce modèle existe
use Models\User;
use Models\EventCategory; // Assurez-vous que ce modèle existe
use Utils\Response;
use Exception;

class EventController {
    private $db;
    private $eventModel;
    private $ticketModel;
    private $userModel;
    private $eventCategoryModel; // Renommé pour la consistance

    public function __construct($db) {
        $this->db = $db;
        $this->eventModel = new Event($db);
        $this->ticketModel = new Ticket($db); // Initialisation du modèle Ticket
        $this->userModel = new User($db);
        $this->eventCategoryModel = new EventCategory($db); // Initialisation du modèle EventCategory
    }

    public function createEvent($data) {
        if (empty($data['title']) || empty($data['description']) || empty($data['start_datetime']) || empty($data['end_datetime'])) {
            Response::error('Les champs titre, description, date de début et date de fin sont requis.', 400);
        }

        $organizerId = $GLOBALS['authenticatedUser']['id'];

        // Gérer l'upload de l'image de l'événement
        $imageUrl = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['image'];
            $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($fileExt, $allowed)) {
                if ($file['error'] === 0) {
                    if ($file['size'] < 5000000) { // 5MB limit
                        $fileNameNew = uniqid('', true) . "." . $fileExt;
                        $uploadDir = __DIR__ . '/../../public/uploads/events/'; 
                        
                        if (!is_dir($uploadDir)) {
                            mkdir($uploadDir, 0777, true);
                        }

                        $fileDestination = $uploadDir . $fileNameNew;
                        
                        if (move_uploaded_file($file['tmp_name'], $fileDestination)) {
                            $imageUrl = '/uploads/events/' . $fileNameNew; 
                        } else {
                            error_log("Erreur: Impossible de déplacer le fichier uploadé vers " . $fileDestination);
                            Response::error('Échec de l\'upload de l\'image de l\'événement.', 500);
                        }
                    } else {
                        Response::error('Votre fichier image est trop volumineux (max 5MB).', 400);
                    }
                } else {
                    Response::error('Il y a eu une erreur lors de l\'upload de votre fichier image.', 500);
                }
            } else {
                Response::error('Vous ne pouvez pas uploader des fichiers de ce type (JPG, JPEG, PNG, GIF uniquement).', 400);
            }
        }


        // Préparer les données de l'événement
        $eventData = [
            'organizer_id' => $organizerId,
            'category_id' => $data['category_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => $data['location'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'country' => $data['country'] ?? null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'start_datetime' => $data['start_datetime'],
            'end_datetime' => $data['end_datetime'],
            'image_url' => $imageUrl, // Utiliser l'URL de l'image uploadée
            'is_public' => isset($data['is_public']) ? (bool)$data['is_public'] : true, // Convertir en booléen
            'status' => $data['status'] ?? 'draft'
        ];

        try {
            $this->db->beginTransaction(); // Démarre une transaction

            $eventId = $this->eventModel->create($eventData);

            if (!$eventId) {
                 throw new Exception('Échec de la création de l\'événement dans la base de données.');
            }

            // Gérer les tickets
            if (isset($data['tickets']) && is_array($data['tickets']) && !empty($data['tickets'])) {
                $ticketsToCreate = [];
                foreach ($data['tickets'] as $ticket) {
                    $ticketsToCreate[] = [
                        'event_id' => $eventId,
                        'type' => $ticket['type'],
                        'description' => $ticket['description'] ?? null,
                        'price' => $ticket['price'],
                        'quantity_total' => $ticket['quantity_total'],
                        'quantity_sold' => 0, // Initialisé à 0
                        'sale_start' => $ticket['sale_start'] ?? null,
                        'sale_end' => $ticket['sale_end'] ?? null,
                        'is_active' => isset($ticket['is_active']) ? (bool)$ticket['is_active'] : true,
                    ];
                }
                $this->ticketModel->createMultiple($ticketsToCreate);
            }

            // Gérer les photos supplémentaires (si implémenté dans le frontend)
            // Cette partie dépendra de la structure de votre FormData pour les photos multiples
            // if (isset($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
            //     foreach ($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
            //         // Logique d'upload pour chaque photo
            //     }
            // }

            $this->db->commit(); // Valide la transaction

            $createdEvent = $this->eventModel->findEventByIdWithDetails($eventId);
            Response::json(['message' => 'Événement créé avec succès.', 'event' => $createdEvent], 201);

        } catch (Exception $e) {
            $this->db->rollBack(); // Annule la transaction en cas d'erreur
            error_log("Erreur lors de la création de l'événement: " . $e->getMessage());
            Response::error('Échec de la création de l\'événement: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Récupère tous les événements ou les événements filtrés.
     * @param array $filters Filtres de recherche (ex: query, city, organizer_id).
     */
    public function getAllEvents($filters = []) { // Accepte les filtres
        try {
            // Passe les filtres directement à la méthode findAll du modèle Event
            $events = $this->eventModel->findAll($filters); 

            // La logique d'inclusion des informations de l'organisateur et de la catégorie
            // est maintenant gérée par findEventByIdWithDetails pour les vues détaillées.
            // Pour une liste, nous pouvons soit la faire ici, soit la laisser simple.
            // Pour le dashboard organisateur, on a besoin de ces infos.
            foreach ($events as &$event) {
                if (isset($event['organizer_id'])) {
                    $organizer = $this->userModel->findById($event['organizer_id']);
                    if ($organizer) {
                        unset($organizer['password_hash']); // Supprimer l'info sensible
                        $event['organizer'] = $organizer;
                    }
                }
                if (isset($event['category_id'])) {
                    $category = $this->eventCategoryModel->findById($event['category_id']);
                    if ($category) {
                        $event['category'] = $category;
                    }
                }
                // Optionnel: Inclure un résumé des tickets si nécessaire pour la liste
                // $event['tickets_summary'] = $this->eventModel->getTicketsSummaryForEvent($event['id']);
            }
            unset($event); // Rompre la référence du dernier élément

            Response::json(['events' => $events]);
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des événements: " . $e->getMessage());
            Response::error('Erreur lors de la récupération des événements.', 500);
        }
    }

    public function getEventById($id) {
        try {
            $event = $this->eventModel->findEventByIdWithDetails($id); // Utilise la nouvelle méthode détaillée

            if (!$event) {
                Response::error('Événement non trouvé.', 404);
            }

            // Vérifier l'accès pour les événements non publics
            if (!$event['is_public']) {
                $authenticatedUser = $GLOBALS['authenticatedUser'] ?? null;
                if (!$authenticatedUser || ($authenticatedUser['id'] !== $event['organizer_id'] && $authenticatedUser['role_name'] !== 'admin')) {
                    Response::error('Accès refusé: Cet événement est privé.', 403);
                }
            }

            Response::json(['event' => $event]);
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération de l'événement: " . $e->getMessage());
            Response::error('Erreur lors de la récupération de l\'événement.', 500);
        }
    }

    public function updateEvent($id, $data) {
        $authenticatedUser = $GLOBALS['authenticatedUser'];
        $userRoleName = $authenticatedUser['role_name'];

        try {
            $event = $this->eventModel->findById($id);

            if (!$event) {
                Response::error('Événement non trouvé.', 404);
            }

            // Vérifier les permissions
            if ($event['organizer_id'] !== $authenticatedUser['id'] && $userRoleName !== 'admin') {
                Response::error('Accès refusé: Vous n\'êtes pas autorisé à modifier cet événement.', 403);
            }

            $this->db->beginTransaction();

            // Filtrer les données de l'événement pour la mise à jour
            // Les données peuvent venir de $_POST (FormData) ou $requestBody (JSON)
            $updateData = [];
            if (empty($data) && !empty($_POST)) { // Si $data est vide mais $_POST est rempli (FormData)
                $data = $_POST; // Utiliser $_POST pour les champs de texte
            }
            
            $allowedEventFields = [
                'category_id', 'title', 'description', 'location', 'address', 'city', 'country',
                'latitude', 'longitude', 'start_datetime', 'end_datetime', 'is_public', 'status'
            ];
            foreach ($allowedEventFields as $field) {
                if (isset($data[$field])) {
                    $updateData[$field] = $data[$field];
                }
            }
            
            // Gérer l'upload de l'image de l'événement
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) { // Nom du champ 'image'
                $file = $_FILES['image'];
                $fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowed = ['jpg', 'jpeg', 'png', 'gif'];

                if (in_array($fileExt, $allowed)) {
                    if ($file['error'] === 0) {
                        if ($file['size'] < 5000000) { // 5MB limit
                            $fileNameNew = uniqid('', true) . "." . $fileExt;
                            $uploadDir = __DIR__ . '/../../public/uploads/events/'; 
                            
                            if (!is_dir($uploadDir)) {
                                mkdir($uploadDir, 0777, true);
                            }

                            $fileDestination = $uploadDir . $fileNameNew;
                            
                            if (move_uploaded_file($file['tmp_name'], $fileDestination)) {
                                $updateData['image_url'] = '/uploads/events/' . $fileNameNew; 
                            } else {
                                error_log("Erreur: Impossible de déplacer le fichier uploadé vers " . $fileDestination);
                                Response::error('Échec de l\'upload de l\'image de l\'événement.', 500);
                            }
                        } else {
                            Response::error('Votre fichier image est trop volumineux (max 5MB).', 400);
                        }
                    } else {
                        Response::error('Il y a eu une erreur lors de l\'upload de votre fichier image.', 500);
                    }
                } else {
                    Response::error('Vous ne pouvez pas uploader des fichiers de ce type (JPG, JPEG, PNG, GIF uniquement).', 400);
                }
            } elseif (array_key_exists('image_url', $data) && $data['image_url'] === null) {
                // Si 'image_url' est explicitement null dans les données, cela signifie qu'il faut supprimer l'image existante
                $updateData['image_url'] = null;
            }


            $this->eventModel->update($id, $updateData);

            // Gérer les tickets
            if (isset($data['tickets'])) {
                // Supprimer les anciens tickets et recréer les nouveaux pour simplifier
                $this->ticketModel->deleteByEventId($id);
                if (!empty($data['tickets'])) {
                    $ticketsToCreate = [];
                    foreach ($data['tickets'] as $ticket) {
                        $ticketsToCreate[] = [
                            'event_id' => $id,
                            'type' => $ticket['type'],
                            'description' => $ticket['description'] ?? null,
                            'price' => $ticket['price'],
                            'quantity_total' => $ticket['quantity_total'],
                            'quantity_sold' => $ticket['quantity_sold'] ?? 0,
                            'sale_start' => $ticket['sale_start'] ?? null,
                            'sale_end' => $ticket['sale_end'] ?? null,
                            'is_active' => isset($ticket['is_active']) ? (bool)$ticket['is_active'] : true,
                        ];
                    }
                    $this->ticketModel->createMultiple($ticketsToCreate);
                }
            }

            $this->db->commit();

            $updatedEvent = $this->eventModel->findEventByIdWithDetails($id);
            Response::json(['message' => 'Événement mis à jour avec succès', 'event' => $updatedEvent]);

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur lors de la mise à jour de l'événement: " . $e->getMessage());
            Response::error('Échec de la mise à jour de l\'événement: ' . $e->getMessage(), 500);
        }
    }

    public function deleteEvent($id) {
        $authenticatedUser = $GLOBALS['authenticatedUser'];
        $userRoleName = $authenticatedUser['role_name'];

        try {
            $event = $this->eventModel->findById($id);

            if (!$event) {
                Response::error('Événement non trouvé.', 404);
            }

            // Vérifier les permissions
            if ($event['organizer_id'] !== $authenticatedUser['id'] && $userRoleName !== 'admin') {
                Response::error('Accès refusé: Vous n\'êtes pas autorisé à supprimer cet événement.', 403);
            }

            $this->db->beginTransaction();
            // Les triggers ON DELETE CASCADE dans la DB gèreront la suppression des tickets, photos, etc.
            $this->eventModel->delete($id);
            $this->db->commit();

            Response::json(['message' => 'Événement supprimé avec succès.']);

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur lors de la suppression de l'événement: " . $e->getMessage());
            Response::error('Échec de la suppression de l\'événement: ' . $e->getMessage(), 500);
        }
    }
    }
