<?php
require_once "../includes/session_check.php";

// Check if user is admin
if (!is_admin()) {
    redirect("../customer/dashboard.php");
}

// Get statistics
$stats = [];

// Total customers
$result = $conn->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'customer'");
$stats['total_customers'] = $result->fetch_assoc()['total'];

// Total stations
$result = $conn->query("SELECT COUNT(*) as total FROM stations");
$stats['total_stations'] = $result->fetch_assoc()['total'];

// Active sessions
$result = $conn->query("SELECT COUNT(*) as total FROM sessions WHERE status = 'active'");
$stats['active_sessions'] = $result->fetch_assoc()['total'];

// Today's revenue
$result = $conn->query("SELECT SUM(amount_paid) as total FROM sessions WHERE DATE(created_at) = CURDATE() AND status = 'completed'");
$stats['today_revenue'] = $result->fetch_assoc()['total'] ?? 0;

// Get recent sessions
$recent_sessions = $conn->query("
    SELECT s.*, u.full_name, st.station_name 
    FROM sessions s
    JOIN users u ON s.user_id = u.user_id
    JOIN stations st ON s.station_id = st.station_id
    ORDER BY s.created_at DESC
    LIMIT 10
");

// Get all stations with status
$stations = $conn->query("SELECT * FROM stations ORDER BY station_number");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Admin Panel</div>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="manage_users.php">Users</a>
                <a href="manage_stations.php">Stations</a>
                <a href="manage_sessions.php">Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme">
                    <span id="theme-icon">🌙</span>
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Dashboard Overview</h1>
        <p class="welcome">Welcome back, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! 👋</p>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?php echo $stats['total_customers']; ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💻</div>
                <div class="stat-value"><?php echo $stats['total_stations']; ?></div>
                <div class="stat-label">Total Stations</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚡</div>
                <div class="stat-value"><?php echo $stats['active_sessions']; ?></div>
                <div class="stat-label">Active Sessions</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value"><?php echo format_currency($stats['today_revenue']); ?></div>
                <div class="stat-label">Today's Revenue</div>
            </div>
        </div>

        <div class="section">
            <h2>Station Status</h2>
            <div class="stations-grid">
                <?php while ($station = $stations->fetch_assoc()): ?>
                    <div class="station-card <?php echo $station['status']; ?>">
                        <div class="station-number">PC <?php echo $station['station_number']; ?></div>
                        <div class="station-name"><?php echo htmlspecialchars($station['station_name']); ?></div>
                        <div class="station-status"><?php echo ucfirst($station['status']); ?></div>
                        <div class="station-rate"><?php echo format_currency($station['hourly_rate']); ?>/hr</div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="section">
            <h2>Recent Sessions</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Station</th>
                            <th>Start Time</th>
                            <th>Duration</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($session = $recent_sessions->fetch_assoc()): ?>
                            <tr>
                                <td>#<?php echo $session['session_id']; ?></td>
                                <td><?php echo htmlspecialchars($session['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($session['station_name']); ?></td>
                                <td><?php echo date('M d, Y H:i', strtotime($session['start_time'])); ?></td>
                                <td><?php echo $session['duration_minutes'] ? $session['duration_minutes'] . ' min' : '-'; ?></td>
                                <td><?php echo $session['amount_paid'] ? format_currency($session['amount_paid']) : '-'; ?></td>
                                <td><span class="badge badge-<?php echo $session['status']; ?>"><?php echo ucfirst($session['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>