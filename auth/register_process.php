<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/Security.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Debug: Log the registration attempt
    error_log("Registration attempt: Name=$name, Email=$email, Phone=$phone");
    
    if (!Security::verifyCSRFToken($csrf_token)) {
        error_log("CSRF token validation failed");
        header('Location: ../pages/register.php?error=' . urlencode('Invalid request - CSRF token mismatch'));
        exit;
    }
    
    $auth = new Auth();
    $result = $auth->register($name, $email, $phone, $password);
    
    error_log("Registration result: " . json_encode($result));
    
    if ($result['success']) {
        header('Location: ../pages/login.php?success=' . urlencode('Registration successful! Please login.'));
    } else {
        header('Location: ../pages/register.php?error=' . urlencode($result['message']));
    }
    exit;
}

header('Location: ../pages/register.php');
exit;
?>