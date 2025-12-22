<?php
require_once 'config.php';

header("Content-Type: application/json");

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        getBookings();
        break;
    case 'POST':
        if (isLoggedIn()) {
            createBooking();
        } else {
            jsonResponse(['error' => 'Unauthorized'], 401);
        }
        break;
    case 'PUT':
        updateBooking();
        break;
    case 'DELETE':
        deleteBooking();
        break;
    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}

function getBookings() {
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    $userId = getCurrentUserId();
    $isAdmin = isAdmin();
    
    try {
        if ($isAdmin) {
            // Admin can see all bookings
            $stmt = $pdo->prepare("
                SELECT b.*, s.title as service_title, s.category as service_category,
                       u.full_name as customer_name, u.email as customer_email
                FROM bookings b
                LEFT JOIN services s ON b.service_id = s.id
                LEFT JOIN users u ON b.user_id = u.id
                ORDER BY b.created_at DESC
            ");
            $stmt->execute();
            $bookings = $stmt->fetchAll();
        } else {
            // Customers can only see their own bookings
            $stmt = $pdo->prepare("
                SELECT b.*, s.title as service_title, s.category as service_category
                FROM bookings b
                LEFT JOIN services s ON b.service_id = s.id
                WHERE b.user_id = ?
                ORDER BY b.created_at DESC
            ");
            $stmt->execute([$userId]);
            $bookings = $stmt->fetchAll();
        }
        
        jsonResponse(['bookings' => $bookings]);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to fetch bookings'], 500);
    }
}

function createBooking() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['service_id', 'booking_date', 'booking_time', 'duration_minutes'];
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
        // Check if service exists and get price
        $serviceStmt = $pdo->prepare("SELECT * FROM services WHERE id = ? AND is_active = 1");
        $serviceStmt->execute([$data->service_id]);
        $service = $serviceStmt->fetch();
        
        if (!$service) {
            jsonResponse(['error' => 'Service not found'], 404);
        }
        
        // Check if slot is available (basic validation - you might want to add more complex logic)
        $checkStmt = $pdo->prepare("
            SELECT COUNT(*) as conflicting_bookings
            FROM bookings 
            WHERE service_id = ? 
            AND booking_date = ? 
            AND (
                (booking_time <= ? AND ADDTIME(booking_time, '00:60:00') > ?)
                OR (booking_time >= ? AND ADDTIME(?, '00:60:00') <= booking_time)
            )
            AND status IN ('pending', 'confirmed')
        ");
        
        $startTime = date('H:i:s', strtotime($data->booking_time) - 3600); // 1 hour before
        $endTime = date('H:i:s', strtotime($data->booking_time) + ($data->duration_minutes * 60) + 3600); // 1 hour after
        
        $checkStmt->execute([
            $data->service_id,
            $data->booking_date,
            $data->booking_time,
            $endTime,
            $startTime
        ]);
        
        $conflicting = $checkStmt->fetch();
        if ($conflicting['conflicting_bookings'] > 0) {
            jsonResponse(['error' => 'Time slot not available'], 409);
        }
        
        // Create booking
        $totalPrice = $service['price'] * ($data->duration_minutes / 60);
        
        $stmt = $pdo->prepare("
            INSERT INTO bookings (user_id, service_id, booking_date, booking_time, duration_minutes, total_price, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            getCurrentUserId(),
            $data->service_id,
            $data->booking_date,
            $data->booking_time,
            $data->duration_minutes,
            $totalPrice
        ]);
        
        jsonResponse([
            'success' => true,
            'message' => 'Booking created successfully',
            'booking_id' => $pdo->lastInsertId()
        ], 201);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to create booking'], 500);
    }
}

function updateBooking() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data->id)) {
        jsonResponse(['error' => 'Booking ID is required'], 400);
    }
    
    $userId = getCurrentUserId();
    $isAdmin = isAdmin();
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        // Check if booking exists and user has permission
        $checkStmt = $pdo->prepare("
            SELECT * FROM bookings 
            WHERE id = ? AND (user_id = ? OR ? = 1)
        ");
        $checkStmt->execute([$data->id, $userId, $isAdmin]);
        $booking = $checkStmt->fetch();
        
        if (!$booking) {
            jsonResponse(['error' => 'Booking not found'], 404);
        }
        
        // Update booking
        $updateFields = [];
        $params = [$data->id, $userId, $isAdmin];
        
        if (isset($data->status) && in_array($data->status, ['pending', 'confirmed', 'cancelled', 'completed'])) {
            $updateFields[] = "status = ?";
            $params[] = $data->status;
        }
        
        if (isset($data->notes)) {
            $updateFields[] = "notes = ?";
            $params[] = sanitizeInput($data->notes);
        }
        
        if (empty($updateFields)) {
            jsonResponse(['error' => 'No valid fields to update'], 400);
        }
        
        $sql = "UPDATE bookings SET " . implode(', ', $updateFields) . " WHERE id = ? AND (user_id = ? OR ? = 1)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        jsonResponse(['success' => true, 'message' => 'Booking updated successfully']);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to update booking'], 500);
    }
}

function deleteBooking() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data->id)) {
        jsonResponse(['error' => 'Booking ID is required'], 400);
    }
    
    $userId = getCurrentUserId();
    $isAdmin = isAdmin();
    
    $pdo = getConnection();
    if (!$pdo) {
        jsonResponse(['error' => 'Database connection failed'], 500);
    }
    
    try {
        // Check if booking exists and user has permission
        $checkStmt = $pdo->prepare("
            SELECT * FROM bookings 
            WHERE id = ? AND (user_id = ? OR ? = 1)
        ");
        $checkStmt->execute([$data->id, $userId, $isAdmin]);
        $booking = $checkStmt->fetch();
        
        if (!$booking) {
            jsonResponse(['error' => 'Booking not found'], 404);
        }
        
        // Soft delete booking
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND (user_id = ? OR ? = 1)");
        $stmt->execute([$data->id, $userId, $isAdmin]);
        
        jsonResponse(['success' => true, 'message' => 'Booking cancelled successfully']);
    } catch (PDOException $e) {
        jsonResponse(['error' => 'Failed to cancel booking'], 500);
    }
}
?>
