<?php

// Configure session security
ini_set('session.use_only_cookies', 1);
ini_set('session.use_strict_mode', 1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false, // Use true when deployed with HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}