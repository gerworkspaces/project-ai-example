<?php
session_start();
require_once '../api/config.php';

// Check if user is logged in and is admin
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../index.html');
    exit;
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Get dashboard data
$pdo = getConnection();
$stats = [
    'total_users' => 0,
    'total_bookings' => 0,
    'pending_bookings' => 0,
    'revenue' => 0,
    'total_services' => 0
];

try {
    // Total users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE is_active = 1");
    $stats['total_users'] = $stmt->fetch()['count'];
    
    // Total services
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM services WHERE is_active = 1");
    $stats['total_services'] = $stmt->fetch()['count'];
    
    // Total bookings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
    $stats['total_bookings'] = $stmt->fetch()['count'];
    
    // Pending bookings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'");
    $stats['pending_bookings'] = $stmt->fetch()['count'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT SUM(total_price) as revenue FROM bookings WHERE status != 'cancelled'");
    $result = $stmt->fetch();
    $stats['revenue'] = $result['revenue'] ?? 0;
    
    // Recent users for management
    $stmt = $pdo->query("SELECT id, username, email, full_name, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();
    
    // Recent bookings for management
    $stmt = $pdo->query("
        SELECT b.*, u.full_name, u.email as customer_email, s.title as service_title
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN services s ON b.service_id = s.id
        ORDER BY b.created_at DESC
        LIMIT 10
    ");
    $recent_bookings = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Failed to fetch stats: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - TechSolutions</title>
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--shadow-dark);
        }
        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            padding: 2rem;
            text-align: center;
        }
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        .admin-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 2rem;
        }
        .admin-nav {
            background: var(--surface-color);
            padding: 1rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .admin-nav h3 {
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        .admin-nav ul {
            list-style: none;
        }
        .admin-nav li {
            margin-bottom: 0.5rem;
        }
        .admin-nav a {
            color: var(--text-light);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }
        .admin-nav a:hover {
            color: var(--primary-color);
        }
        .table-container {
            background: var(--surface-color);
            padding: 1.5rem;
            border-radius: 15px;
            box-shadow: 8px 8px 20px var(--shadow-dark), -8px -8px 20px var(--shadow-light);
        }
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .admin-table th {
            background: var(--bg-color);
            color: var(--text-dark);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid var(--surface-color);
        }
        .admin-table td {
            padding: 1rem;
            border-bottom: 1px solid var(--shadow-light);
        }
        .admin-table tr:hover {
            background: var(--bg-color);
        }
        .status-badge {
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
        .user-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        .btn-small {
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-edit {
            background: var(--primary-color);
            color: white;
        }
        .btn-delete {
            background: var(--accent-color);
            color: white;
        }
        .btn-small:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }
        @media (max-width: 768px) {
            .admin-content {
                grid-template-columns: 1fr;
            }
            .admin-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body class="admin-body">
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-cogs"></i> Admin Dashboard</h1>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="?logout=true" class="btn btn-secondary" style="margin-left: 1rem;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <!-- Dashboard Stats -->
        <div class="admin-stats">
            <div class="stat-card neomorph">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card neomorph">
                <div class="stat-number"><?php echo $stats['total_services']; ?></div>
                <div class="stat-label">Total Services</div>
            </div>
            <div class="stat-card neomorph">
                <div class="stat-number"><?php echo $stats['total_bookings']; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card neomorph">
                <div class="stat-number"><?php echo $stats['pending_bookings']; ?></div>
                <div class="stat-label">Pending Bookings</div>
            </div>
            <div class="stat-card neomorph">
                <div class="stat-number">$<?php echo number_format($stats['revenue'], 2); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <div class="admin-content">
            <!-- Navigation -->
            <div class="admin-nav neomorph">
                <h3><i class="fas fa-tachometer-alt"></i> Management</h3>
                <ul>
                    <li><a href="#services"><i class="fas fa-cog"></i> Manage Services</a></li>
                    <li><a href="#bookings"><i class="fas fa-calendar"></i> Manage Bookings</a></li>
                    <li><a href="#users"><i class="fas fa-users"></i> Manage Users</a></li>
                    <li><a href="#reviews"><i class="fas fa-star"></i> Manage Reviews</a></li>
                </ul>
            </div>

            <!-- Users Management Section -->
            <div id="users" class="table-container neomorph">
                <h3><i class="fas fa-users"></i> Recent Users</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $user['role'] === 'admin' ? 'status-confirmed' : ''; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                <td class="action-buttons">
                                    <button class="btn-small btn-edit" onclick="editUser(<?php echo $user['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-small btn-delete" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Bookings Management Section -->
            <div id="bookings" class="table-container neomorph" style="display: none;">
                <h3><i class="fas fa-calendar"></i> Recent Bookings</h3>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_bookings as $booking): ?>
                            <tr>
                                <td><?php echo $booking['id']; ?></td>
                                <td class="user-info">
                                    <div class="user-avatar"><?php echo strtoupper(substr($booking['customer_email'], 0, 1)); ?></div>
                                    <div><?php echo htmlspecialchars($booking['customer_name']); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($booking['service_title']); ?></td>
                                <td><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></td>
                                <td>$<?php echo number_format($booking['total_price'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo $booking['status']; ?>
                                    </span>
                                </td>
                                <td class="action-buttons">
                                    <button class="btn-small btn-edit" onclick="editBooking(<?php echo $booking['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-small btn-delete" onclick="deleteBooking(<?php echo $booking['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function showSection(sectionId) {
            // Hide all sections
            document.querySelectorAll('.table-container').forEach(section => {
                section.style.display = 'none';
            });
            
            // Show selected section
            const targetSection = document.getElementById(sectionId);
            if (targetSection) {
                targetSection.style.display = 'block';
            }
        }

        function editUser(userId) {
            if (confirm('Are you sure you want to edit this user?')) {
                window.location.href = 'edit-user.php?id=' + userId;
            }
        }

        function deleteUser(userId) {
            if (confirm('Are you sure you want to delete this user?')) {
                fetch('../api/services.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        endpoint: 'users',
                        id: userId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function editBooking(bookingId) {
            if (confirm('Are you sure you want to edit this booking?')) {
                window.location.href = 'edit-booking.php?id=' + bookingId;
            }
        }

        function deleteBooking(bookingId) {
            if (confirm('Are you sure you want to cancel this booking?')) {
                fetch('../api/bookings.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({id: bookingId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.error);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Navigation
        document.querySelectorAll('.admin-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const section = this.getAttribute('href').substring(1);
                showSection(section);
            });
        });
    </script>
</body>
</html>
