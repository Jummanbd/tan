<?php
/**
 * Google OAuth Callback Handler - Professional Implementation
 * 
 * Follows flow: /login → Google Click → Google OAuth → Callback → Session Created → Redirect → /profile
 * 
 * @package RestaurantDelivery\auth
 * @version 1.0.0
 */

// Include required files
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Helpers.php';

// Initialize or resume session - ensure it's active
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.cookie_samesite', 'Lax');
    Session::init();
} elseif (session_status() === PHP_SESSION_DISABLED) {
    // Session is disabled, can't proceed
    die('Sessions are disabled. Please enable sessions.');
} else {
    // Session is already active, just ensure it's writable
    // Regenerate to prevent session fixation
    if (!isset($_SESSION['initialized'])) {
        session_regenerate_id(true);
        $_SESSION['initialized'] = true;
    }
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

try {
    // Handle AJAX endpoint for auth URL generation
    if (isset($_GET['action']) && $_GET['action'] === 'get_auth_url') {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type');

        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit();
        }

        // Debug logging
        error_log("Google OAuth - Generating auth URL. Session ID: " . session_id());
        
        // Generate secure state token
        $state = bin2hex(random_bytes(16));
        $_SESSION['oauth_state'] = $state;
        error_log("Google OAuth - State saved to session: " . substr($state, 0, 8) . "...");

        // Build OAuth parameters
        $redirectUri = defined('GOOGLE_REDIRECT_URI') ? GOOGLE_REDIRECT_URI : (BASE_URL . '/auth/google_callback');
        error_log("Google OAuth - Redirect URI: " . $redirectUri);
        
        $params = [
            'client_id' => GOOGLE_CLIENT_ID,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'state' => $state,
            'prompt' => 'consent'
        ];

        // Generate authorization URL
        $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);

        echo json_encode([
            'success' => true,
            'message' => 'Authorization URL generated',
            'data' => [
                'auth_url' => $authUrl,
                'state' => $state,
                'provider' => 'google'
            ]
        ]);
        exit;
    }

    // Handle OAuth callback
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['code'])) {
        Helpers::setErrorMessage('Invalid OAuth callback');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    $code = $_GET['code'];
    $state = $_GET['state'] ?? '';
    $error = $_GET['error'] ?? '';
    
    // Debug logging
    error_log("Google OAuth Callback - Session ID: " . session_id());
    error_log("Google OAuth Callback - State from URL: " . substr($state, 0, 8) . "...");
    error_log("Google OAuth Callback - Session oauth_state exists: " . (isset($_SESSION['oauth_state']) ? 'yes' : 'no'));

    // Handle OAuth errors
    if ($error) {
        error_log("Google OAuth Error: " . $error);
        Helpers::setErrorMessage('OAuth authentication failed. Please try again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    // Verify CSRF state
    if (!isset($_SESSION['oauth_state']) || $_SESSION['oauth_state'] !== $state) {
        $sessionState = $_SESSION['oauth_state'] ?? 'not set';
        error_log("Google OAuth State Mismatch - Session state: " . (isset($_SESSION['oauth_state']) ? substr($sessionState, 0, 8) . '...' : 'not set') . " | State received: " . substr($state, 0, 8) . "...");
        Helpers::setErrorMessage('Session expired or invalid. Please try logging in again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    // Clean up state
    unset($_SESSION['oauth_state']);

    // Exchange authorization code for access token
    $tokenData = [
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];

    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($tokenData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        error_log("Google OAuth Token Exchange Failed: " . $response);
        Helpers::setErrorMessage('Token exchange failed. Please try again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    $tokenResponse = json_decode($response, true);
    if (!isset($tokenResponse['access_token'])) {
        error_log("Google OAuth Invalid Token Response");
        Helpers::setErrorMessage('Invalid token response. Please try again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    $accessToken = $tokenResponse['access_token'];

    // Get user information from Google
    $ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken
    ]);

    $userResponse = curl_exec($ch);
    $userHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($userHttpCode !== 200) {
        error_log("Google OAuth User Info Failed: " . $userResponse);
        Helpers::setErrorMessage('Failed to get user information. Please try again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    $googleUser = json_decode($userResponse, true);

    // Validate user data
    $googleId = $googleUser['id'] ?? '';
    $email = $googleUser['email'] ?? '';
    $name = Security::sanitizeInput($googleUser['name'] ?? '');
    $verifiedEmail = $googleUser['verified_email'] ?? false;

    if (empty($googleId) || empty($email) || empty($name)) {
        error_log("Google OAuth Incomplete Data");
        Helpers::setErrorMessage('Incomplete user information. Please try again.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    if (!$verifiedEmail) {
        error_log("Google OAuth Unverified Email: " . $email);
        Helpers::setErrorMessage('Email must be verified to login.');
        header('Location: ' . BASE_URL . '/login');
        exit;
    }

    // Database operations
    $db = Database::getInstance();

    // Check for existing user with Google OAuth
    $existingUserQuery = "SELECT * FROM " . TABLE_USERS . " WHERE oauth_provider = 'google' AND oauth_id = ?";
    $existingUserStmt = $db->prepare($existingUserQuery);
    $existingUserStmt->execute([$googleId]);
    $existingOAuthUser = $existingUserStmt->fetch(PDO::FETCH_ASSOC);

    if ($existingOAuthUser) {
        // Existing user - validate status and login
        if ($existingOAuthUser['account_status'] !== STATUS_ACTIVE) {
            Helpers::setErrorMessage('Account is not active. Please contact support.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        // Update last login
        $updateQuery = "UPDATE " . TABLE_USERS . " SET last_login = NOW() WHERE id = ?";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->execute([$existingOAuthUser['id']]);

        // Create session
        session_regenerate_id(true);
        
        $_SESSION[SESSION_USER_ID] = $existingOAuthUser['id'];
        $_SESSION[SESSION_USER_NAME] = $existingOAuthUser['name'];
        $_SESSION[SESSION_USER_EMAIL] = $existingOAuthUser['email'];
        $_SESSION[SESSION_USER_PHONE] = $existingOAuthUser['phone'];
        $_SESSION[SESSION_USER_ROLE] = $existingOAuthUser['user_role'] ?? ROLE_CUSTOMER;
        $_SESSION['oauth_provider'] = 'google';
        $_SESSION['oauth_id'] = $googleId;

    } else {
        // Check if email exists with different auth method
        $emailUserQuery = "SELECT * FROM " . TABLE_USERS . " WHERE email = ?";
        $emailUserStmt = $db->prepare($emailUserQuery);
        $emailUserStmt->execute([$email]);
        $emailUser = $emailUserStmt->fetch(PDO::FETCH_ASSOC);

        if ($emailUser && $emailUser['oauth_provider'] !== 'google') {
            Helpers::setErrorMessage('Email already registered with a different login method.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        // Create new user
        $insertQuery = "
            INSERT INTO " . TABLE_USERS . " 
            (name, email, phone, account_status, email_verified, oauth_provider, oauth_id, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ";

        $insertStmt = $db->prepare($insertQuery);
        $result = $insertStmt->execute([
            $name,
            $email,
            '', // Phone will be added later
            STATUS_ACTIVE,
            1, // Email verified
            'google',
            $googleId
        ]);

        if (!$result) {
            error_log("Failed to create Google OAuth user");
            Helpers::setErrorMessage('Failed to create account. Please try again.');
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        $newUserId = $db->lastInsertId();

        // Create session for new user
        session_regenerate_id(true);
        
        $_SESSION[SESSION_USER_ID] = $newUserId;
        $_SESSION[SESSION_USER_NAME] = $name;
        $_SESSION[SESSION_USER_EMAIL] = $email;
        $_SESSION[SESSION_USER_PHONE] = '';
        $_SESSION[SESSION_USER_ROLE] = ROLE_CUSTOMER;
        $_SESSION['oauth_provider'] = 'google';
        $_SESSION['oauth_id'] = $googleId;
        $_SESSION['new_oauth_user'] = true;
    }

    // SESSION CREATED SUCCESSFULLY - NOW REDIRECT TO PROFILE
    error_log("Google OAuth Success - Session created for user: " . $email . ", redirecting to profile");
    
    // Debug: Log session data
    error_log("Session data before redirect: " . json_encode([
        'user_id' => $_SESSION[SESSION_USER_ID] ?? 'not_set',
        'user_name' => $_SESSION[SESSION_USER_NAME] ?? 'not_set',
        'user_email' => $_SESSION[SESSION_USER_EMAIL] ?? 'not_set',
        'user_role' => $_SESSION[SESSION_USER_ROLE] ?? 'not_set',
        'oauth_provider' => $_SESSION['oauth_provider'] ?? 'not_set'
    ]));
    
    // Set success message for profile page
    $_SESSION[SESSION_FLASH] = [
        'type' => FLASH_SUCCESS,
        'message' => 'Successfully logged in with Google! Welcome, ' . $name . '!'
    ];
    
    // Clear any login redirect URL
    unset($_SESSION['login_redirect_url']);
    
    // REDIRECT TO PROFILE as per requirements
    header('Location: ' . BASE_URL . '/profile');
    exit;

} catch (Exception $e) {
    error_log("Google OAuth Critical Error: " . $e->getMessage());
    Helpers::setErrorMessage('Authentication failed. Please try again.');
    header('Location: ' . BASE_URL . '/login');
    exit;
}