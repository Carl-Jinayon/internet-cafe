<?php
require_once "../includes/session_check.php";

// Check if user is customer
if (!is_customer()) {
    redirect("../admin/dashboard.php");
}

$user_id = $_SESSION['user_id'];

// Get filter parameter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query based on filter
$where_clause = "s.user_id = ?";
if ($filter !== 'all') {
    $where_clause .= " AND s.status = '" . $conn->real_escape_string($filter) . "'";
}

// Get user's sessions
$stmt = $conn->prepare("
    SELECT s.*, st.station_name, st.station_number, st.hourly_rate
    FROM sessions s
    JOIN stations st ON s.station_id = st.station_id
    WHERE $where_clause
    ORDER BY s.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$sessions = $stmt->get_result();

// Get session statistics
$stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_sessions,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_sessions,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_sessions,
        SUM(duration_minutes) as total_minutes,
        SUM(amount_paid) as total_paid
    FROM sessions
    WHERE user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Sessions - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Internet Cafe</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="start_session.php">Start Session</a>
                <a href="my_sessions.php" class="active">My Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme">
                    <span id="theme-icon">🌙</span>
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>My Gaming Sessions 📊</h1>
        <p class="welcome">Track your gaming history and statistics</p>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">📈</div>
                <div class="stat-value"><?php echo $stats['total_sessions']; ?></div>
                <div class="stat-label">Total Sessions</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⚡</div>
                <div class="stat-value"><?php echo $stats['active_sessions']; ?></div>
                <div class="stat-label">Active Sessions</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-value"><?php echo $stats['completed_sessions']; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏱️</div>
                <div class="stat-value"><?php echo round(($stats['total_minutes'] ?? 0) / 60, 1); ?>h</div>
                <div class="stat-label">Total Hours</div>
            </div>
        </div>

        <div class="section">
            <!-- Filter -->
            <div style="margin-bottom: 20px;">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <select name="filter" onchange="this.form.submit()" style="padding: 10px; border-radius: 8px; border: 2px solid #e0e0e0; min-width: 150px;">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Sessions</option>
                        <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active Only</option>
                        <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="paused" <?php echo $filter === 'paused' ? 'selected' : ''; ?>>Paused</option>
                        <option value="cancelled" <?php echo $filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </form>
            </div>

            <h2>Session History (<?php echo $sessions->num_rows; ?> records)</h2>
            
            <?php if ($sessions->num_rows > 0): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Session ID</th>
                                <th>Station</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Duration</th>
                                <th>Rate</th>
                                <th>Amount Paid</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($session = $sessions->fetch_assoc()): ?>
                                <tr>
                                    <td><strong>#<?php echo $session['session_id']; ?></strong></td>
                                    <td>PC <?php echo $session['station_number']; ?> - <?php echo htmlspecialchars($session['station_name']); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($session['start_time'])); ?></td>
                                    <td>
                                        <?php 
                                        if ($session['end_time']) {
                                            echo date('M d, Y h:i A', strtotime($session['end_time']));
                                        } else {
                                            echo '<span style="color: #667eea; font-weight: bold;">Ongoing</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($session['duration_minutes']) {
                                            $hours = floor($session['duration_minutes'] / 60);
                                            $minutes = $session['duration_minutes'] % 60;
                                            echo $hours > 0 ? "{$hours}h {$minutes}m" : "{$minutes}m";
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo format_currency($session['hourly_rate']); ?>/hr</td>
                                    <td>
                                        <?php 
                                        if ($session['amount_paid']) {
                                            echo '<strong>' . format_currency($session['amount_paid']) . '</strong>';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-<?php echo $session['status']; ?>">
                                            <?php echo ucfirst($session['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Summary -->
                <div style="margin-top: 30px; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px; color: white;">
                    <h3 style="margin-bottom: 15px;">💰 Financial Summary</h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                        <div>
                            <div style="font-size: 0.9em; opacity: 0.9;">Total Paid</div>
                            <div style="font-size: 2em; font-weight: bold;"><?php echo format_currency($stats['total_paid'] ?? 0); ?></div>
                        </div>
                        <div>
                            <div style="font-size: 0.9em; opacity: 0.9;">Average per Session</div>
                            <div style="font-size: 2em; font-weight: bold;">
                                <?php 
                                $avg = ($stats['completed_sessions'] > 0) ? ($stats['total_paid'] / $stats['completed_sessions']) : 0;
                                echo format_currency($avg);
                                ?>
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 0.9em; opacity: 0.9;">Current Balance</div>
                            <div style="font-size: 2em; font-weight: bold;"><?php echo format_currency($_SESSION['balance']); ?></div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 60px; background: #f8f9fa; border-radius: 15px;">
                    <div style="font-size: 4em; margin-bottom: 20px;">📭</div>
                    <h3 style="color: #666; margin-bottom: 10px;">No Sessions Found</h3>
                    <p style="color: #999; margin-bottom: 20px;">
                        <?php 
                        if ($filter !== 'all') {
                            echo "No sessions with status: " . ucfirst($filter);
                        } else {
                            echo "You haven't started any gaming sessions yet.";
                        }
                        ?>
                    </p>
                    <a href="start_session.php" class="btn btn-primary" style="display: inline-block;">Start Your First Session</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>