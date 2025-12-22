<?php
require_once 'config.php';

header("Content-Type: application/json");

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'POST':
        handleLogin();
        break;
    case 'GET':
        if (isset($_GET['action'])) {
            switch ($_GET['action']) {
                case 'logout':
                    handleLogout();
                    break;
                case 'check':
                    checkAuthStatus();
                    break;
                default:
                    jsonResponse(['error' => 'Invalid action'], 400);
            }
        } else {
            jsonResponse(['error' => 'Action required'], 400);
        }
        break;
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function handleLogin() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data->email) || !isset($data->password)) {
        jsonResponse(['error' => 'Email and password are required'], 400);
    }
    
    $email = sanitizeInput($data->email);
    $password = $data->password;
    
    if (authenticateUser($email, $password)) {
        jsonResponse([
            'success' => true,
            'message' => 'Login successful',
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email'],
                'role' => $_SESSION['role']
            ]
        ]);
    } else {
        jsonResponse(['error' => 'Invalid email or password'], 401);
    }
}

function handleLogout() {
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Logged out successfully']);
}

function checkAuthStatus() {
    if (isLoggedIn()) {
        jsonResponse([
            'authenticated' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'email' => $_SESSION['email'],
                'role' => $_SESSION['role']
            ]
        ]);
    } else {
        jsonResponse(['authenticated' => false]);
    }
}
?>
