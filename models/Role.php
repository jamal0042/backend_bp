<?php
// backend/models/Role.php

namespace Models;

use PDO;

class Role extends Model {
    protected $table_name = 'roles';

    public function __construct($db) {
        parent::__construct($db);
    }
}
?>