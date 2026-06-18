<?php
require_once "../includes/session_check.php";

// Check if user is customer
if (!is_customer()) {
    redirect("../admin/dashboard.php");
}

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Check if user already has an active session
$active_session = get_active_session($user_id, $conn);

if ($active_session) {
    $error = "You already have an active session! Please end it before starting a new one.";
}

// Handle session start
if ($_SERVER["REQUEST_METHOD"] == "POST" && !$active_session) {
    $station_id = intval($_POST['station_id']);
    
    // Verify station is available
    $stmt = $conn->prepare("SELECT * FROM stations WHERE station_id = ? AND status = 'available'");
    $stmt->bind_param("i", $station_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $station = $result->fetch_assoc();
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Create new session
            $start_time = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("INSERT INTO sessions (user_id, station_id, start_time, status) VALUES (?, ?, ?, 'active')");
            $stmt->bind_param("iis", $user_id, $station_id, $start_time);
            $stmt->execute();
            
            // Update station status
            $stmt = $conn->prepare("UPDATE stations SET status = 'occupied' WHERE station_id = ?");
            $stmt->bind_param("i", $station_id);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            
            $success = "Session started successfully! Enjoy your gaming time!";
            
            // Redirect to dashboard after 2 seconds
            header("refresh:2;url=dashboard.php");
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error = "Failed to start session. Please try again.";
        }
    } else {
        $error = "Selected station is not available!";
    }
}

// Get available stations
$available_stations = $conn->query("SELECT * FROM stations WHERE status = 'available' ORDER BY station_number");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Session - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Internet Cafe</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="start_session.php" class="active">Start Session</a>
                <a href="my_sessions.php">My Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme">
                    <span id="theme-icon">🌙</span>
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Start Gaming Session 🎮</h1>
        <p class="welcome">Choose your gaming station and start playing!</p>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?> Redirecting to dashboard...</div>
        <?php endif; ?>

        <?php if ($active_session): ?>
            <div class="card">
                <h3>⚠️ Active Session Detected</h3>
                <p>You currently have an active session. Please end your current session before starting a new one.</p>
                <div style="margin-top: 20px;">
                    <a href="dashboard.php" class="btn btn-primary">Go to Dashboard</a>
                    <a href="end_session.php" class="btn btn-danger">End Current Session</a>
                </div>
            </div>
        <?php else: ?>
            <div class="section">
                <div style="background: #e8f4f8; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
                    <h3 style="color: #667eea; margin-bottom: 10px;">💰 Your Balance: <?php echo format_currency($_SESSION['balance']); ?></h3>
                    <p style="color: #666;">Make sure you have sufficient balance to cover your gaming session.</p>
                </div>

                <h2>Select Your Gaming Station</h2>
                
                <?php if ($available_stations->num_rows > 0): ?>
                    <div class="stations-grid">
                        <?php while ($station = $available_stations->fetch_assoc()): ?>
                            <form method="POST" class="station-card available" style="cursor: pointer; transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                                <input type="hidden" name="station_id" value="<?php echo $station['station_id']; ?>">
                                
                                <div class="station-number">PC <?php echo $station['station_number']; ?></div>
                                <div class="station-name"><?php echo htmlspecialchars($station['station_name']); ?></div>
                                <div class="station-status">✅ Available</div>
                                <div class="station-rate"><?php echo format_currency($station['hourly_rate']); ?>/hour</div>
                                
                                <div style="margin: 15px 0; padding: 10px; background: rgba(255,255,255,0.5); border-radius: 8px;">
                                    <p style="font-size: 0.9em; color: #333; margin: 0;">
                                        <?php echo htmlspecialchars($station['specs']); ?>
                                    </p>
                                </div>
                                
                                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;" onclick="return confirm('Start session on <?php echo htmlspecialchars($station['station_name']); ?>?')">
                                    🎮 Start Session
                                </button>
                            </form>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align: center; padding: 60px; background: #f8f9fa; border-radius: 15px;">
                        <div style="font-size: 4em; margin-bottom: 20px;">😔</div>
                        <h3 style="color: #666; margin-bottom: 10px;">No Stations Available</h3>
                        <p style="color: #999;">All gaming stations are currently occupied. Please check back in a few minutes.</p>
                        <a href="dashboard.php" class="btn btn-primary" style="margin-top: 20px; display: inline-block;">Back to Dashboard</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="section" style="margin-top: 30px;">
                <h3 style="color: #667eea;">ℹ️ Session Information</h3>
                <ul style="line-height: 2; color: #666;">
                    <li>You can only have one active session at a time</li>
                    <li>Sessions are charged per minute based on the hourly rate</li>
                    <li>Make sure you have sufficient balance before starting</li>
                    <li>You can end your session anytime from the dashboard</li>
                    <li>Payment will be automatically calculated when you end the session</li>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>