<?php
// backend_bp/utils/Response.php

namespace Utils;

class Response {
    /**
     * Sends a JSON response.
     * @param mixed $data The data to encode as JSON.
     * @param int $statusCode The HTTP status code.
     */
    public static function json($data, $statusCode = 200) {
        // Clear any previous output buffers to prevent "headers already sent" errors
        if (ob_get_contents()) {
            ob_end_clean();
        }
        
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit(); // Terminate script execution after sending response
    }

    /**
     * Sends a JSON error response.
     * @param string $message The error message.
     * @param int $statusCode The HTTP status code.
     */
    public static function error($message, $statusCode = 500) {
        // Clear any previous output buffers
        if (ob_get_contents()) {
            ob_end_clean();
        }

        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode(['message' => $message]);
        exit(); // Terminate script execution after sending response
    }
}
