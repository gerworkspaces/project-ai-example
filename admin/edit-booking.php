<?php
require_once '../api/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: index.php');
    exit;
}

// Get booking details
$bookingId = $_GET['id'] ?? null;
$pdo = getConnection();

if (!$bookingId) {
    header('Location: bookings.php');
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT b.*, s.title as service_title, s.description as service_description, 
               s.price as service_price, s.duration_minutes as service_duration,
               s.category as service_category, b.booking_date, b.booking_time,
               u.full_name as customer_name, u.email as customer_email
        FROM bookings b
        LEFT JOIN services s ON b.service_id = s.id
        LEFT JOIN users u ON b.user_id = u.id
        WHERE b.id = ?
    ");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        header('Location: bookings.php');
        exit;
    }
    
    // Get available services for dropdown
    $stmt = $pdo->query("SELECT id, title FROM services WHERE is_active = 1 ORDER BY title");
    $services = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to fetch booking: " . $e->getMessage());
    $booking = null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Booking - TechSolutions</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .edit-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 2rem;
        }
        .edit-header {
            background: var(--surface-color);
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .edit-header h2 {
            color: var(--text-dark);
            margin-bottom: 1rem;
        }
        .edit-form {
            background: var(--surface-color);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        .form-group {
            margin-bottom: 1.5rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-dark);
            font-weight: 600;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 1rem;
            background: var(--bg-color);
            border: 2px solid var(--shadow-dark);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 10px rgba(99, 102, 241, 0.2);
        }
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }
        .btn-group {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        .btn-primary {
            background: var(--gradient-1);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-secondary {
            background: var(--surface-color);
            color: var(--text-dark);
            border: 2px solid var(--shadow-dark);
            padding: 1rem 2rem;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(99, 102, 241, 0.3);
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px var(--shadow-dark), -5px -5px 15px var(--shadow-light);
        }
        .booking-info {
            background: var(--bg-color);
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .booking-info h3 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        .booking-info p {
            margin-bottom: 0.5rem;
            color: var(--text-light);
        }
        .booking-info strong {
            color: var(--text-dark);
        }
        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending {
            background: #fbbf24;
            color: #92400e;
        }
        .status-confirmed {
            background: #34d399;
            color: white;
        }
        .status-completed {
            background: #10b981;
            color: white;
        }
        .status-cancelled {
            background: #ef4444;
            color: white;
        }
        @media (max-width: 768px) {
            .edit-container {
                padding: 1rem;
            }
            .form-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body class="admin-body">
    <div class="edit-container">
        <div class="edit-header">
            <a href="bookings.php" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Bookings
            </a>
            <h2><i class="fas fa-edit"></i> Edit Booking</h2>
        </div>
        
        <form class="edit-form" action="edit-booking.php" method="POST">
            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
            
            <div class="form-row">
                <div class="form-group">
                    <label for="customer_name">Customer Name:</label>
                    <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($booking['customer_name']); ?>" readonly>
                </div>
                <div class="form-group">
                    <label for="customer_email">Customer Email:</label>
                    <input type="email" id="customer_email" name="customer_email" value="<?php echo htmlspecialchars($booking['customer_email']); ?>" readonly>
                </div>
            </div>
            
            <div class="form-group">
                <label for="service_id">Service:</label>
                    <select id="service_id" name="service_id" required>
                        <option value="">Select a service</option>
                        <?php foreach ($services as $service): ?>
                            <option value="<?php echo $service['id']; ?>" <?php echo ($service['id'] == $booking['service_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($service['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="booking_date">Booking Date:</label>
                    <input type="date" id="booking_date" name="booking_date" value="<?php echo $booking['booking_date']; ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="booking_time">Booking Time:</label>
                    <input type="time" id="booking_time" name="booking_time" value="<?php echo $booking['booking_time']; ?>" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="duration">Duration (hours):</label>
                    <input type="number" id="duration" name="duration" value="<?php echo $booking['duration_minutes'] / 60; ?>" min="1" max="8" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="notes">Additional Notes:</label>
                    <textarea id="notes" name="notes" rows="4" placeholder="Any special requirements..."><?php echo htmlspecialchars($booking['notes']); ?></textarea>
                </div>
            </div>
            
            <div class="form-group">
                <label for="status">Booking Status:</label>
                    <select id="status" name="status" required>
                        <option value="pending" <?php echo ($booking['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo ($booking['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo ($booking['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo ($booking['status'] == 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label for="total_price">Total Price:</label>
                <input type="text" id="total_price" name="total_price" value="<?php echo number_format($booking['total_price'], 2); ?>" readonly>
                </div>
            </div>
            
            <div class="btn-group">
                <button type="submit" class="btn-primary">Update Booking</button>
                <a href="delete-booking.php?id=<?php echo $booking['id']; ?>" class="btn-secondary">
                    <i class="fas fa-trash"></i> Delete Booking
                </a>
            </div>
        </form>
    </div>

    <script>
        function validateForm() {
            const customerName = document.getElementById('customer_name').value.trim();
            const serviceId = document.getElementById('service_id').value;
            const bookingDate = document.getElementById('booking_date').value;
            const bookingTime = document.getElementById('booking_time').value;
            const duration = document.getElementById('duration').value;
            
            if (!customerName || !serviceId || !bookingDate || !bookingTime || !duration) {
                alert('Please fill in all required fields');
                return false;
            }
            
            // Validate date is not in the past
            const selectedDate = new Date(bookingDate);
            const today = new Date();
            if (selectedDate < today.setHours(0,0,0,0)) {
                alert('Booking date cannot be in the past');
                return false;
            }
            
            return true;
        }

        // Handle form submission
        document.querySelector('.edit-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (validateForm()) {
                this.submit();
            }
        });
    </script>
</body>
</html>
