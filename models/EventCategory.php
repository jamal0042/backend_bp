<?php
// backend/models/EventCategory.php

namespace Models;

use PDO;

class EventCategory extends Model {
    protected $table_name = 'event_categories';

    public function __construct($db) {
        parent::__construct($db);
    }
}
?>