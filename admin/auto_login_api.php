<?php
/**
 * Admin Auto Login API Endpoint
 * Returns JavaScript that can be used for auto-login
 */

header('Content-Type: application/javascript');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Security.php';
require_once __DIR__ . '/../classes/AuthAdmin.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$auth = new AuthAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'auto_login') {
    // Validate CSRF token if available
    if (isset($_POST['csrf_token']) && isset($_SESSION['csrf_token'])) {
        if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            echo json_encode(['success' => false, 'message' => 'CSRF token mismatch']);
            exit;
        }
    }
    
    if ($auth->isLoggedIn()) {
        echo json_encode(['success' => true, 'message' => 'Already logged in']);
        exit;
    }
    
    // Auto login credentials
    $result = $auth->login('admin', 'admin123');
    
    if ($result['success']) {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        echo json_encode(['success' => true, 'message' => 'Auto login successful']);
    } else {
        echo json_encode(['success' => false, 'message' => $result['message']]);
    }
    exit;
}

// JavaScript for auto-login
?>
// Auto Login JavaScript
function autoLoginAdmin() {
    return fetch('auto_login_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=auto_login&csrf_token=' + (document.querySelector('input[name="csrf_token"]')?.value || '')
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'dashboard.php';
        } else {
            alert('Auto login failed: ' + data.message);
        }
        return data;
    })
    .catch(error => {
        console.error('Auto login error:', error);
        alert('Auto login failed');
    });
}

// Bookmarklet code (copy this to browser bookmarks)
// javascript:(function(){fetch('auto_login_api.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=auto_login'}).then(r=>r.json()).then(d=>d.success?window.location.href='dashboard.php':alert('Failed: '+d.message)).catch(e=>{console.error(e);alert('Auto login failed')});})();

// Auto-execute if on login page
if (window.location.pathname.includes('login.php')) {
    // Uncomment the next line to enable automatic login on page load
    // autoLoginAdmin();
}