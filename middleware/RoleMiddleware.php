<?php
// backend/middleware/RoleMiddleware.php

namespace Middleware;

use Utils\Response;
use Models\Role;
use Config\Database;

class RoleMiddleware {
    public function authorize(array $allowedRoles) {
        if (!isset($GLOBALS['authenticatedUser']) || !isset($GLOBALS['authenticatedUser']['role_name'])) {
            Response::error('Accès refusé: Authentification requise.', 403);
        }

        $userRoleName = $GLOBALS['authenticatedUser']['role_name'];

        if (!in_array($userRoleName, $allowedRoles)) {
            Response::error('Accès refusé: Vous n\'avez pas les permissions nécessaires.', 403);
        }
    }
}
?>