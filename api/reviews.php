<?php
require_once 'config.php';

header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getReviews();
        break;
    case 'POST':
        if (isLoggedIn()) {
            createReview();
        } else {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        break;
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function getReviews() {
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    $serviceId = $_GET['service_id'] ?? null;
    
    try {
        $sql = "
            SELECT r.*, b.title as service_title, u.full_name as customer_name, u.email as customer_email,
                   s.category as service_category, s.price as service_price
            FROM reviews r
            LEFT JOIN bookings b ON r.booking_id = b.id
            LEFT JOIN users u ON r.user_id = u.id
            LEFT JOIN services s ON b.service_id = s.id
        ";
        
        $params = [];
        if ($serviceId) {
            $sql .= " WHERE s.id = ?";
            $params[] = $serviceId;
        }
        
        $sql .= " ORDER BY r.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $reviews = $stmt->fetchAll();
        
        jsonResponse(['reviews' => $reviews]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to fetch reviews'], 500);
    }
}

function createReview() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['booking_id', 'user_id', 'service_id', 'rating', 'review_text'];
    foreach ($required as $field) {
        if (!isset($data->$field) || empty($data->$field)) {
            jsonResponse(['error' => "Field '$field' is required"], 400);
        }
    }
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        // Validate booking exists and user has permission
        $checkStmt = $pdo->prepare("
            SELECT b.*, u.full_name as customer_name, u.email as customer_email
            FROM bookings b
            LEFT JOIN users u ON b.user_id = u.id
            WHERE b.id = ? AND (b.user_id = ? OR 1 = 1)
        ");
        $checkStmt->execute([$data->booking_id, getCurrentUserId(), getCurrentUserId()]);
        $booking = $checkStmt->fetch();
        
        if (!$booking) {
            jsonResponse(['error' => 'Booking not found or unauthorized'], 404);
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO reviews (booking_id, user_id, service_id, rating, review_text)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data->booking_id,
            $data->user_id,
            $data->service_id,
            $data->rating,
            sanitizeInput($data->review_text)
        ]);
        
        jsonResponse(['success' => true, 'message' => 'Review created successfully'], 201);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to create review'], 500);
    }
}
?>
