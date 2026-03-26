<?php
// helpers/Csrf.php
class Csrf {
    public static function token(): string  // Generate or retrieve CSRF token
    {   // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (empty($_SESSION['_csrf_token'])) { // Generate new token
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(16)); // 32-char hex
        }
        return $_SESSION['_csrf_token']; // Return token
    }
// Verify CSRF token
    public static function verify(?string $token): bool
    {  // Ensure session is started
        if (session_status() === PHP_SESSION_NONE) session_start(); // Ensure session is started
        return isset($_SESSION['_csrf_token']) && hash_equals($_SESSION['_csrf_token'], (string)$token); // Timing-safe comparison  
    }
}

?>