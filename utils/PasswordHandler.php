<?php
// backend/utils/PasswordHandler.php

namespace Utils;

class PasswordHandler {
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}
?>