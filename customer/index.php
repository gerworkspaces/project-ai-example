<?php
require_once '../api/config.php';

// Redirect to login if not logged in
if (!isLoggedIn()) {
    header('Location: ../index.html');
    exit;
}

// Get user's bookings and available services
$pdo = getConnection();
$userId = getCurrentUserId();

try {
    // Get user's bookings
    $stmt = $pdo->prepare("
        SELECT b.*, s.title as service_title, s.description as service_description, 
               s.price as service_price, s.duration_minutes as service_duration,
               s.category as service_category
        FROM bookings b
        LEFT JOIN services s ON b.service_id = s.id
        WHERE b.user_id = ?
        ORDER BY b.booking_date DESC, b.booking_time DESC
    ");
    $stmt->execute([$userId]);
    $bookings = $stmt->fetchAll();
    
    // Get available services
    $stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY category, title");
    $services = $stmt->fetchAll();
    
    // Group services by category
    $servicesByCategory = [];
    foreach ($services as $service) {
        $servicesByCategory[$service['category']][] = $service;
    }
    
} catch (PDOException $e) {
    error_log("Failed to fetch data: " . $e->getMessage());
    $bookings = [];
    $servicesByCategory = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Portal - TechSolutions</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .customer-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }
        .customer-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--shadow-dark);
        }
        .customer-header h1 {
            color: var(--text-dark);
        }
        .user-menu {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        .user-name {
            font-weight: 600;
            color: var(--text-dark);
        }
        .logout-btn {
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .logout-btn:hover {
            background: #dc2626;
        }
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        .booking-summary {
            background: var(--surface-color);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .booking-summary h2 {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        .booking-stats {
            display: flex;
            justify-content: space-around;
            margin-top: 1rem;
        }
        .booking-stat {
            text-align: center;
        }
        .booking-stat h3 {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .booking-stat p {
            color: var(--text-light);
        }
        .services-section {
            background: var(--surface-color);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .service-category {
            margin-bottom: 2rem;
        }
        .service-category h3 {
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        .service-card {
            background: var(--bg-color);
            padding: 1.5rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            border: 2px solid transparent;
        }
        .service-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary-color);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.2);
        }
        .service-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        .service-description {
            color: var(--text-light);
            margin-bottom: 1rem;
            line-height: 1.6;
        }
        .service-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .service-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        .service-duration {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        .book-btn {
            background: var(--gradient-1);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .book-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(99, 102, 241, 0.3);
        }
        .bookings-section {
            background: var(--surface-color);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .bookings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .booking-item {
            background: var(--bg-color);
            padding: 1.5rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border-left: 4px solid transparent;
            transition: all 0.3s ease;
        }
        .booking-item:hover {
            border-left-color: var(--primary-color);
            transform: translateX(5px);
        }
        .booking-date {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .booking-service {
            font-size: 1rem;
            color: var(--text-dark);
            margin-bottom: 0.5rem;
        }
        .booking-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .booking-status {
            padding: 0.3rem 0.8rem;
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
        .booking-price {
            font-weight: 700;
            color: var(--primary-color);
        }
        .no-bookings {
            text-align: center;
            padding: 3rem;
            color: var(--text-light);
        }
        .no-bookings i {
            font-size: 3rem;
            color: var(--shadow-dark);
            margin-bottom: 1rem;
        }
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .service-grid {
                grid-template-columns: 1fr;
            }
            .booking-stats {
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>
<body class="customer-body">
    <div class="customer-container">
        <div class="customer-header">
            <h1><i class="fas fa-user-circle"></i> Customer Portal</h1>
            <div class="user-menu">
                <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                <a href="../api/auth.php?action=logout" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <div class="dashboard-grid">
            <!-- Booking Summary -->
            <div class="booking-summary neomorph">
                <h2><i class="fas fa-calendar-check"></i> Booking Summary</h2>
                <div class="booking-stats">
                    <div class="booking-stat">
                        <h3><?php echo count($bookings); ?></h3>
                        <p>Total Bookings</p>
                    </div>
                    <div class="booking-stat">
                        <h3><?php 
                            echo count(array_filter($bookings, function($b) {
                                return in_array($b['status'], ['confirmed', 'completed']);
                            })); 
                        ?></h3>
                        <p>Active Bookings</p>
                    </div>
                    <div class="booking-stat">
                        <h3><?php 
                            echo count(array_filter($bookings, function($b) {
                                return $b['status'] === 'completed';
                            })); 
                        ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
            </div>

            <!-- Services Section -->
            <div class="services-section neomorph">
                <h2><i class="fas fa-concierge-bell"></i> Book a Service</h2>
                <?php foreach ($servicesByCategory as $category => $categoryServices): ?>
                    <div class="service-category">
                        <h3>
                            <i class="fas <?php echo getCategoryIcon($category); ?>"></i>
                            <?php echo htmlspecialchars($category); ?>
                        </h3>
                        <div class="service-grid">
                            <?php foreach ($categoryServices as $service): ?>
                                <div class="service-card" onclick="showBookingModal(<?php echo $service['id']; ?>)">
                                    <h4 class="service-title"><?php echo htmlspecialchars($service['title']); ?></h4>
                                    <p class="service-description"><?php echo htmlspecialchars(substr($service['description'], 0, 100)); ?></p>
                                    <div class="service-details">
                                        <div class="service-price">$<?php echo number_format($service['price'], 2); ?></div>
                                        <div class="service-duration"><?php echo $service['duration_minutes']; ?> min</div>
                                    </div>
                                    <button class="book-btn">
                                        <i class="fas fa-plus"></i> Book Now
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Recent Bookings -->
        <div class="bookings-section neomorph">
            <div class="bookings-header">
                <h2><i class="fas fa-history"></i> Recent Bookings</h2>
                <button class="btn btn-secondary" onclick="refreshBookings()">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
            </div>
            <?php if (empty($bookings)): ?>
                <div class="no-bookings">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No bookings yet</h3>
                    <p>Start by booking a service from the options above.</p>
                </div>
            <?php else: ?>
                <?php foreach (array_slice($bookings, 0, 5) as $booking): ?>
                    <div class="booking-item">
                        <div class="booking-date">
                            <i class="fas fa-calendar"></i>
                            <?php echo date('F j, Y', strtotime($booking['booking_date'])); ?>
                        </div>
                        <div class="booking-service">
                            <strong><?php echo htmlspecialchars($booking['service_title']); ?></strong>
                        </div>
                        <div class="booking-details">
                            <span class="booking-status status-<?php echo $booking['status']; ?>">
                                <?php echo $booking['status']; ?>
                            </span>
                            <span class="booking-price">$<?php echo number_format($booking['total_price'], 2); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="booking-modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Book Service</h3>
                <button class="close-modal" onclick="closeBookingModal()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="bookingForm">
                    <input type="hidden" id="serviceId" name="service_id">
                    <div class="form-group">
                        <label for="bookingDate">Booking Date:</label>
                        <input type="date" id="bookingDate" name="booking_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label for="bookingTime">Preferred Time:</label>
                        <input type="time" id="bookingTime" name="booking_time" required>
                    </div>
                    <div class="form-group">
                        <label for="duration">Duration (hours):</label>
                        <select id="duration" name="duration">
                            <option value="1">1 hour</option>
                            <option value="2">2 hours</option>
                            <option value="3">3 hours</option>
                            <option value="4">4 hours</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="notes">Additional Notes:</label>
                        <textarea id="notes" name="notes" rows="3" placeholder="Any special requirements..."></textarea>
                    </div>
                    <button type="submit" class="book-btn">
                        <i class="fas fa-check"></i> Confirm Booking
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let selectedServiceId = null;

        function getCategoryIcon(category) {
            const icons = {
                'Development': 'fa-code',
                'Cloud': 'fa-cloud',
                'Security': 'fa-shield-alt',
                'Consulting': 'fa-lightbulb',
                'Marketing': 'fa-bullhorn'
            };
            return icons[category] || 'fa-cog';
        }

        function showBookingModal(serviceId) {
            selectedServiceId = serviceId;
            document.getElementById('bookingModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            
            // Load service details
            fetch(`../api/services.php?id=${serviceId}`)
                .then(response => response.json())
                .then(service => {
                    if (service.services && service.services.length > 0) {
                        const serv = service.services[0];
                        document.getElementById('serviceId').value = serv.id;
                        // Set default date to today
                        document.getElementById('bookingDate').valueAsDate = new Date().toISOString().split('T')[0];
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function closeBookingModal() {
            document.getElementById('bookingModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            document.getElementById('bookingForm').reset();
        }

        function refreshBookings() {
            location.reload();
        }

        // Handle booking form submission
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('../api/bookings.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeBookingModal();
                    refreshBookings();
                    alert('Booking created successfully!');
                } else {
                    alert('Error: ' + data.error);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to create booking. Please try again.');
            });
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bookingModal');
            if (event.target === modal) {
                closeBookingModal();
            }
        }
    </script>
</body>
</html>

<?php
function getCategoryIcon($category) {
    $icons = [
        'Development' => 'fa-code',
        'Cloud' => 'fa-cloud',
        'Security' => 'fa-shield-alt',
        'Consulting' => 'fa-lightbulb',
        'Marketing' => 'fa-bullhorn'
    ];
    return $icons[$category] ?? 'fa-cog';
}
?>
