<?php
require_once "../includes/session_check.php";

// Check if user is customer
if (!is_customer()) {
    redirect("../admin/dashboard.php");
}

$user_id = $_SESSION['user_id'];

// Get user's current balance
$stmt = $conn->prepare("SELECT balance FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$_SESSION['balance'] = $user['balance'];

// Check for active session
$active_session = get_active_session($user_id, $conn);

// Get available stations
$available_stations = $conn->query("SELECT * FROM stations WHERE status = 'available' ORDER BY station_number");

// Get user statistics
$stats = [];

// Total sessions
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM sessions WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats['total_sessions'] = $result->fetch_assoc()['total'];

// Total spent
$stmt = $conn->prepare("SELECT SUM(amount_paid) as total FROM sessions WHERE user_id = ? AND status = 'completed'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stats['total_spent'] = $result->fetch_assoc()['total'] ?? 0;

// Recent sessions
$stmt = $conn->prepare("
    SELECT s.*, st.station_name, st.station_number
    FROM sessions s
    JOIN stations st ON s.station_id = st.station_id
    WHERE s.user_id = ?
    ORDER BY s.created_at DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_sessions = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Internet Cafe</div>
            <div class="nav-links">
                <a href="dashboard.php" class="active">Dashboard</a>
                <a href="start_session.php">Start Session</a>
                <a href="my_sessions.php">My Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme">
                    <span id="theme-icon">🌙</span>
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>! 🎮</h1>
        <p class="welcome">Your gaming station awaits!</p>

        <!-- Active Session Alert -->
        <?php if ($active_session): ?>
            <?php
            $stmt = $conn->prepare("SELECT * FROM stations WHERE station_id = ?");
            $stmt->bind_param("i", $active_session['station_id']);
            $stmt->execute();
            $current_station = $stmt->get_result()->fetch_assoc();
            ?>
            <div class="timer-display">
                <div class="timer-label">🎯 Active Session - <?php echo htmlspecialchars($current_station['station_name']); ?></div>
                <div class="timer-value" id="timer-value">00:00:00</div>
                <div class="timer-info">
                    Started: <?php echo date('M d, Y h:i A', strtotime($active_session['start_time'])); ?><br>
                    Rate: <?php echo format_currency($current_station['hourly_rate']); ?>/hour
                </div>
                <div class="action-buttons">
                    <a href="end_session.php" class="btn btn-danger">End Session</a>
                </div>
            </div>
            
            <script src="../js/script.js"></script>
            <script>
                // Start the timer
                startTimer(<?php echo strtotime($active_session['start_time']) * 1000; ?>);
            </script>
        <?php else: ?>
            <div class="success-message" style="text-align: center; font-size: 1.1em;">
                ✅ No active session. Ready to start gaming?
                <a href="start_session.php" style="color: #667eea; font-weight: bold; text-decoration: underline;">Start a session now!</a>
            </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value"><?php echo format_currency($user['balance']); ?></div>
                <div class="stat-label">Current Balance</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value"><?php echo $stats['total_sessions']; ?></div>
                <div class="stat-label">Total Sessions</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💸</div>
                <div class="stat-value"><?php echo format_currency($stats['total_spent']); ?></div>
                <div class="stat-label">Total Spent</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💻</div>
                <div class="stat-value"><?php echo $available_stations->num_rows; ?></div>
                <div class="stat-label">Available PCs</div>
            </div>
        </div>

        <!-- Available Stations -->
        <div class="section">
            <h2>Available Gaming Stations</h2>
            <?php if ($available_stations->num_rows > 0): ?>
                <div class="stations-grid">
                    <?php while ($station = $available_stations->fetch_assoc()): ?>
                        <div class="station-card available">
                            <div class="station-number">PC <?php echo $station['station_number']; ?></div>
                            <div class="station-name"><?php echo htmlspecialchars($station['station_name']); ?></div>
                            <div class="station-status">Available</div>
                            <div class="station-rate"><?php echo format_currency($station['hourly_rate']); ?>/hr</div>
                            <p style="font-size: 0.9em; color: #666; margin-top: 10px;"><?php echo htmlspecialchars($station['specs']); ?></p>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #999;">No stations currently available. Please check back later.</p>
            <?php endif; ?>
        </div>

        <!-- Recent Sessions -->
        <div class="section">
            <h2>Recent Sessions</h2>
            <?php if ($recent_sessions->num_rows > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Session ID</th>
                                <th>Station</th>
                                <th>Start Time</th>
                                <th>Duration</th>
                                <th>Amount Paid</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($session = $recent_sessions->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $session['session_id']; ?></td>
                                    <td>PC <?php echo $session['station_number']; ?> - <?php echo htmlspecialchars($session['station_name']); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($session['start_time'])); ?></td>
                                    <td><?php echo $session['duration_minutes'] ? $session['duration_minutes'] . ' min' : '-'; ?></td>
                                    <td><?php echo $session['amount_paid'] ? format_currency($session['amount_paid']) : '-'; ?></td>
                                    <td><span class="badge badge-<?php echo $session['status']; ?>"><?php echo ucfirst($session['status']); ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="my_sessions.php" class="btn btn-primary">View All Sessions</a>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: #999;">No sessions yet. Start your first gaming session!</p>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>