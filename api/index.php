<?php
// backend_bp/api/index.php

// --- DÉBUT DES EN-TÊTES CORS ---
// Ces lignes doivent être au TOUT DÉBUT de votre fichier, avant tout autre output (même les espaces)
header("Access-Control-Allow-Origin: http://localhost:5173"); 
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Max-Age: 3600");

// Gérer les requêtes OPTIONS (pré-vol CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit(); 
}
// --- FIN DES EN-TÊTES CORS ---


// --- DÉBOGAGE : Ajout de logs pour comprendre l'URI et le routage ---
error_log("--- API Request Start ---");
error_log("REQUEST_URI: " . $_SERVER['REQUEST_URI']);
error_log("SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME']);
error_log("PHP_SELF: " . $_SERVER['PHP_SELF']);
error_log("QUERY_STRING: " . $_SERVER['QUERY_STRING']);
error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
error_log("Content-Type Header: " . ($_SERVER['CONTENT_TYPE'] ?? 'N/A'));
// --- FIN DÉBOGAGE ---

// CORRECTION: Assurez-vous que le chemin vers autoload.php est correct
// Si index.php est dans backend_bp/api/, alors vendor/ est dans backend_bp/
require_once __DIR__ . '/../vendor/autoload.php'; 

use Utils\Response;
use Config\Database;
use Controllers\AuthController;
use Controllers\EventController;
use Controllers\OrderController;
use Middleware\AuthMiddleware;
use Middleware\RoleMiddleware;
use Models\EventCategory; 


// Obtenir l'URI et la méthode HTTP
$requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$requestMethod = $_SERVER['REQUEST_METHOD'];

// --- DÉBOGAGE : Lire le corps de la requête brute ---
$rawInput = file_get_contents('php://input');
error_log("Raw PHP Input: " . $rawInput);
// --- FIN DÉBOGAGE ---

$requestBody = []; // Initialiser $requestBody comme un tableau vide

// Détecter le type de contenu et lire les données en conséquence
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $requestBody = json_decode($rawInput, true);
} elseif (strpos($contentType, 'multipart/form-data') !== false || strpos($contentType, 'application/x-www-form-urlencoded') !== false) {
    // Pour multipart/form-data et form-urlencoded, les données sont déjà dans $_POST
    $requestBody = $_POST;
}

// --- DÉBOGAGE : Log de $requestBody après décodage/lecture ---
error_log("Decoded/Parsed Request Body: " . print_r($requestBody, true));
// --- FIN DÉBOGAGE ---


// --- DÉBOGAGE : Log de $requestUri après parse_url ---
error_log("Parsed requestUri: " . $requestUri);
// --- FIN DÉBOGAGE ---

// Initialiser la base de données
$database = new Database();
$db = $database->getConnection();

// Initialiser les contrôleurs
$authController = new AuthController($db);
$eventController = new EventController($db);
$orderController = new OrderController($db);

// Initialiser les middlewares
$authMiddleware = new AuthMiddleware($db);
$roleMiddleware = new RoleMiddleware();

// Système de routage simple
$pathSegments = explode('/', trim($requestUri, '/'));
$apiBase = 'api'; // Le segment 'api' dans l'URL (ex: /api/users)

// --- DÉBOGAGE : Log de $pathSegments ---
error_log("pathSegments: " . implode(', ', $pathSegments));
// --- FIN DÉBOGAGE ---

// Trouver l'index du segment 'api'
$apiIndex = array_search($apiBase, $pathSegments);

// --- DÉBOGAGE : Log de $apiIndex ---
error_log("apiIndex: " . ($apiIndex !== false ? $apiIndex : 'not found'));
// --- FIN DÉBOGAGE ---

if ($apiIndex === false) {
    Response::json(['message' => 'API endpoint not found. (Debug: api segment missing in URI)'], 404);
    exit();
}

// Extraire les segments après 'api'
$resource = isset($pathSegments[$apiIndex + 1]) ? $pathSegments[$apiIndex + 1] : '';
$id = isset($pathSegments[$apiIndex + 2]) ? $pathSegments[$apiIndex + 2] : null;
$action = isset($pathSegments[$apiIndex + 3]) ? $pathSegments[$apiIndex + 3] : null;

// --- DÉBOGAGE : Log des variables de routage finales ---
error_log("Resource: " . $resource);
error_log("ID: " . ($id ?? 'null'));
error_log("Action: " . ($action ?? 'null'));
// --- FIN DÉBOGAGE ---

try {
    switch ($resource) {
        case 'auth':
            if ($requestMethod === 'POST') {
                if ($id === 'register') {
                    // --- DÉBOGAGE : Log des données passées au contrôleur d'authentification ---
                    error_log("Calling AuthController->register with data: " . print_r($requestBody, true));
                    // --- FIN DÉBOGAGE ---
                    $authController->register($requestBody); // $requestBody contiendra $_POST si multipart/form-data
                } elseif ($id === 'login') {
                    $authController->login($requestBody);
                } else {
                    Response::json(['message' => 'Auth endpoint not found.'], 404);
                }
            } elseif ($requestMethod === 'GET' && $id === 'me') {
                $authMiddleware->authenticate(); 
                $authController->getMe();
            } elseif ($requestMethod === 'PUT' && $id && $id !== 'me') { 
                // Pour les PUT, on s'attend généralement à du JSON, donc $requestBody est correct.
                // Si vous envoyez des fichiers via PUT, cela nécessiterait une gestion plus complexe.
                $authMiddleware->authenticate(); 
                $authController->updateProfile($id, $requestBody);
            } else {
                Response::json(['message' => 'Method not allowed for auth resource.'], 405);
            }
            break;

        case 'events':
            error_log("Entering 'events' case.");
            if ($requestMethod === 'GET') {
                if ($id) {
                    $eventController->getEventById($id);
                } else {
                    $eventController->getAllEvents($_GET); 
                }
            } elseif ($requestMethod === 'POST') {
                $authMiddleware->authenticate(); 
                $roleMiddleware->authorize(['organizer', 'admin']); 
                // Pour la création d'événement, si elle inclut des fichiers, $requestBody doit être $_POST
                // L'EventController doit être capable de gérer $_FILES et $_POST.
                $eventController->createEvent($requestBody); 
            } elseif ($requestMethod === 'PUT' && $id) {
                $authMiddleware->authenticate(); 
                $roleMiddleware->authorize(['organizer', 'admin']); 
                $eventController->updateEvent($id, $requestBody);
            } elseif ($requestMethod === 'DELETE' && $id) {
                $authMiddleware->authenticate(); 
                $roleMiddleware->authorize(['organizer', 'admin']); 
                $eventController->deleteEvent($id);
            } else {
                Response::json(['message' => 'Method not allowed for events resource.'], 405);
            }
            break;

        case 'orders':
            error_log("Entering 'orders' case.");
            $authMiddleware->authenticate(); 
            if ($requestMethod === 'POST') {
                $orderController->createOrder($requestBody);
            } elseif ($requestMethod === 'GET') {
                if ($id) {
                    $orderController->getOrderById($id);
                } else {
                    $orderController->getUserOrders(); 
                }
            } else {
                Response::json(['message' => 'Method not allowed for orders resource.'], 405);
            }
            break;

        case 'event_categories':
            error_log("Entering 'event_categories' case.");
            if ($requestMethod === 'GET') {
                // Instanciez le modèle EventCategory ici
                $eventCategoryModel = new EventCategory($db); 
                $categories = $eventCategoryModel->findAll();
                Response::json($categories);
            } else {
                Response::json(['message' => 'Method not allowed for event_categories resource.'], 405);
            } 
            break;

        default:
            error_log("Entering 'default' case (Resource not found). Resource was: " . $resource);
            Response::json(['message' => 'Resource not found.'], 404);
            break;
    }
} catch (Exception $e) {
    error_log("Caught exception: " . $e->getMessage() . " on line " . $e->getLine() . " in " . $e->getFile());
    Response::json(['message' => $e->getMessage()], $e->getCode() ?: 500);
}
error_log("--- API Request End ---");
?>
