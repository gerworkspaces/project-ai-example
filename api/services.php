<?php
require_once 'config.php';

header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getServices();
        break;
    case 'POST':
        if (isLoggedIn() && isAdmin()) {
            createService();
        } else {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        break;
    case 'PUT':
        if (isLoggedIn() && isAdmin()) {
            updateService();
        } else {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        break;
    case 'DELETE':
        if (isLoggedIn() && isAdmin()) {
            deleteService();
        } else {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        break;
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function getServices() {
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    $category = $_GET['category'] ?? null;
    
    try {
        if ($category) {
            $stmt = $pdo->prepare("SELECT * FROM services WHERE category = ? AND is_active = 1 ORDER BY title");
            $stmt->execute([$category]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM services WHERE is_active = 1 ORDER BY category, title");
            $stmt->execute();
        }
        
        $services = $stmt->fetchAll();
        jsonResponse(['services' => $services]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to fetch services'], 500);
    }
}

function createService() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['title', 'description', 'category', 'price', 'duration_minutes'];
    foreach ($required as $field) {
        if (!isset($data[$field]) || empty($data[$field])) {
            jsonResponse(['error' => "Field '$field' is required"], 400);
        }
    }
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO services (title, description, category, price, duration_minutes) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            sanitizeInput($data['title']),
            sanitizeInput($data['description']),
            sanitizeInput($data['category']),
            $data['price'],
            $data['duration_minutes']
        ]);
        
        jsonResponse(['success' => true, 'message' => 'Service created successfully'], 201);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to create service'], 500);
    }
}

function updateService() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['error' => 'Service ID is required'], 400);
    }
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        // Check if service exists
        $checkStmt = $pdo->prepare("SELECT id FROM services WHERE id = ?");
        $checkStmt->execute([$data['id']]);
        if (!$checkStmt->fetch()) {
            jsonResponse(['error' => 'Service not found'], 404);
        }
        
        $stmt = $pdo->prepare("UPDATE services SET title = ?, description = ?, category = ?, price = ?, duration_minutes = ? WHERE id = ?");
        $stmt->execute([
            sanitizeInput($data['title']),
            sanitizeInput($data['description']),
            sanitizeInput($data['category']),
            $data['price'],
            $data['duration_minutes'],
            $data['id']
        ]);
        
        jsonResponse(['success' => true, 'message' => 'Service updated successfully']);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to update service'], 500);
    }
}

function deleteService() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        jsonResponse(['error' => 'Service ID is required'], 400);
    }
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        // Check if service exists
        $checkStmt = $pdo->prepare("SELECT id FROM services WHERE id = ?");
        $checkStmt->execute([$data['id']]);
        if (!$checkStmt->fetch()) {
            jsonResponse(['error' => 'Service not found'], 404);
        }
        
        // Soft delete - mark as inactive instead of actually deleting
        $stmt = $pdo->prepare("UPDATE services SET is_active = 0 WHERE id = ?");
        $stmt->execute([$data['id']]);
        
        jsonResponse(['success' => true, 'message' => 'Service deleted successfully']);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to delete service'], 500);
    }
}
?>
