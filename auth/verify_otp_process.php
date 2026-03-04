<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Helpers.php';

Session::init();

$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

function sendJsonResponse($success, $message, $redirect = null) {
    global $isAjax;
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'redirect' => $redirect
        ]);
        exit;
    }
    if ($success && $redirect) {
        header('Location: ' . $redirect);
        exit;
    }
    Helpers::setErrorMessage($message);
    header('Location: ' . BASE_URL . '/verify_otp');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

$input = $_POST;

if (empty($input)) {
    sendJsonResponse(false, 'Invalid input data');
}

$otp = $input['otp'] ?? '';

if (empty($otp)) {
    $otpParts = [];
    for ($i = 0; $i < 6; $i++) {
        if (!empty($input["otp_$i"])) {
            $otpParts[] = $input["otp_$i"];
        }
    }
    $otp = implode('', $otpParts);
}

$otp = trim($otp);
$verification_type = isset($input['verification_type']) ? Security::sanitizeInput($input['verification_type']) : 'email';
$csrf_token = $input['csrf_token'] ?? '';

if (!Security::validateCSRFToken($csrf_token)) {
    sendJsonResponse(false, 'Invalid request token. Please refresh and try again.');
}

if (!isset($_SESSION['otp_verification'])) {
    error_log("SECURITY: OTP verification attempted without session - IP: " . $_SERVER['REMOTE_ADDR']);
    sendJsonResponse(false, 'No verification session found');
}

$otp_data = $_SESSION['otp_verification'];
$user_id = $otp_data['user_id'];
$sent_at = $otp_data['sent_at'];

if (time() - $sent_at > 900) {
    unset($_SESSION['otp_verification']);
    sendJsonResponse(false, 'OTP has expired. Please request a new one.');
}

$db = Database::getInstance();

$query = "
    SELECT id, email_verification_token, email_verification_expires_at, email, name, phone, email_verified, account_status
    FROM " . TABLE_USERS . " 
    WHERE id = ?
";

$stmt = $db->prepare($query);
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    sendJsonResponse(false, 'User not found or already verified');
}

$expires_at = $user['email_verification_expires_at'];

if ($expires_at && strtotime($expires_at) < time()) {
    sendJsonResponse(false, 'OTP has expired. Please request a new one.');
}

$stored_hash = $user['email_verification_token'];

if (!password_verify($otp, $stored_hash)) {
    error_log("SECURITY: Invalid OTP attempt for user ID $user_id - IP: " . $_SERVER['REMOTE_ADDR']);
    
    $failed_attempts = $_SESSION['otp_failed_attempts'] ?? 0;
    $failed_attempts++;
    $_SESSION['otp_failed_attempts'] = $failed_attempts;
    
    if ($failed_attempts >= 5) {
        error_log("SECURITY: OTP lockout triggered for user ID $user_id after $failed_attempts failed attempts - IP: " . $_SERVER['REMOTE_ADDR']);
        unset($_SESSION['otp_verification']);
        unset($_SESSION['otp_failed_attempts']);
        
        sendJsonResponse(false, 'Too many failed attempts. Please start over.');
    }
    
    $remaining_attempts = 5 - $failed_attempts;
    sendJsonResponse(false, "Invalid OTP. {$remaining_attempts} attempts remaining.");
}

$db->beginTransaction();

try {
    $update_query = "
        UPDATE " . TABLE_USERS . " 
        SET account_status = ?, 
            email_verified = ?, 
            email_verification_token = NULL, 
            email_verification_expires_at = NULL
        WHERE id = ?
    ";
    $update_params = [STATUS_ACTIVE, 1, $user_id];
    
    $update_stmt = $db->prepare($update_query);
    $result = $update_stmt->execute($update_params);
    
    if (!$result) {
        throw new Exception('Failed to update user status');
    }
    
    $user_query = "
        SELECT id, name, email, phone, account_status, email_verified 
        FROM " . TABLE_USERS . " 
        WHERE id = ?
    ";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$user_id]);
    $verified_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$verified_user) {
        throw new Exception('Failed to retrieve updated user data');
    }
    
    session_regenerate_id(true);
    
    $_SESSION[SESSION_USER_ID] = $verified_user['id'];
    $_SESSION[SESSION_USER_NAME] = $verified_user['name'];
    $_SESSION[SESSION_USER_EMAIL] = $verified_user['email'];
    $_SESSION[SESSION_USER_PHONE] = $verified_user['phone'] ?? '';
    $_SESSION[SESSION_USER_ROLE] = ROLE_CUSTOMER;
    $_SESSION['login_time'] = time();
    
    unset($_SESSION['otp_verification']);
    unset($_SESSION['otp_failed_attempts']);
    
    $db->commit();
    
    $redirectUrl = BASE_URL . '/profile';
    
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'OTP verified! Welcome to your profile.',
            'redirect' => $redirectUrl
        ]);
        exit;
    }
    
    Helpers::setSuccessMessage('OTP verified! Welcome to your profile.');
    header('Location: ' . $redirectUrl);
    exit;

} catch (Exception $e) {
    $db->rollBack();
    error_log("OTP verification error: " . $e->getMessage());
    
    sendJsonResponse(false, 'Verification failed. Please try again.');
}
