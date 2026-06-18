<?php
require_once "../includes/session_check.php";

// Check if user is admin
if (!is_admin()) {
    redirect("../customer/dashboard.php");
}

$message = "";
$error = "";

// Handle session actions (CRUD operations)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        // UPDATE - End session
        if ($_POST['action'] === 'end_session') {
            $session_id = intval($_POST['session_id']);
            
            // Get session details
            $stmt = $conn->prepare("SELECT * FROM sessions WHERE session_id = ? AND (status = 'active' OR status = 'paused')");
            $stmt->bind_param("i", $session_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $session = $result->fetch_assoc();
                $start_time = strtotime($session['start_time']);
                $end_time = time();
                $duration_minutes = round(($end_time - $start_time) / 60);
                
                // Get station rate
                $stmt = $conn->prepare("SELECT hourly_rate FROM stations WHERE station_id = ?");
                $stmt->bind_param("i", $session['station_id']);
                $stmt->execute();
                $station = $stmt->get_result()->fetch_assoc();
                
                $amount_due = calculate_session_cost($duration_minutes, $station['hourly_rate']);
                
                // Get user's current balance
                $stmt = $conn->prepare("SELECT balance FROM users WHERE user_id = ?");
                $stmt->bind_param("i", $session['user_id']);
                $stmt->execute();
                $user_data = $stmt->get_result()->fetch_assoc();
                $user_balance = $user_data['balance'];
                
                // Check if user has sufficient balance
                if ($user_balance < $amount_due) {
                    $error = "Cannot end session! User has insufficient balance. Balance: " . format_currency($user_balance) . ", Required: " . format_currency($amount_due);
                } else {
                    // Start transaction
                    $conn->begin_transaction();
                    
                    try {
                        // Update session
                        $end_datetime = date('Y-m-d H:i:s');
                        $stmt = $conn->prepare("UPDATE sessions SET end_time = ?, duration_minutes = ?, amount_due = ?, amount_paid = ?, status = 'completed' WHERE session_id = ?");
                        $stmt->bind_param("siddi", $end_datetime, $duration_minutes, $amount_due, $amount_due, $session_id);
                        $stmt->execute();
                        
                        // Update station status to available
                        $stmt = $conn->prepare("UPDATE stations SET status = 'available' WHERE station_id = ?");
                        $stmt->bind_param("i", $session['station_id']);
                        $stmt->execute();
                        
                        // IMPORTANT: Deduct from user balance
                        $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE user_id = ?");
                        $stmt->bind_param("di", $amount_due, $session['user_id']);
                        $stmt->execute();
                        
                        // IMPORTANT: Record payment
                        $stmt = $conn->prepare("INSERT INTO payments (user_id, session_id, amount, payment_type, notes) VALUES (?, ?, ?, 'session_payment', 'Session ended by admin')");
                        $stmt->bind_param("iid", $session['user_id'], $session_id, $amount_due);
                        $stmt->execute();
                        
                        // Commit transaction
                        $conn->commit();
                        
                        $message = "Session ended successfully! Amount " . format_currency($amount_due) . " deducted from user balance.";
                    } catch (Exception $e) {
                        // Rollback on error
                        $conn->rollback();
                        $error = "Failed to end session: " . $e->getMessage();
                    }
                }
            } else {
                $error = "Session not found or already ended!";
            }
        }
        
        // DELETE - Cancel session
        elseif ($_POST['action'] === 'cancel_session') {
            $session_id = intval($_POST['session_id']);
            
            $stmt = $conn->prepare("SELECT * FROM sessions WHERE session_id = ?");
            $stmt->bind_param("i", $session_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $session = $result->fetch_assoc();
                
                // Update session status to cancelled
                $stmt = $conn->prepare("UPDATE sessions SET status = 'cancelled' WHERE session_id = ?");
                $stmt->bind_param("i", $session_id);
                
                if ($stmt->execute()) {
                    // Update station if session was active or paused
                    if ($session['status'] === 'active' || $session['status'] === 'paused') {
                        update_station_status($session['station_id'], 'available', $conn);
                    }
                    $message = "Session cancelled successfully!";
                } else {
                    $error = "Failed to cancel session!";
                }
            }
        }
        
        // UPDATE - Pause session
        elseif ($_POST['action'] === 'pause_session') {
            $session_id = intval($_POST['session_id']);
            
            $stmt = $conn->prepare("UPDATE sessions SET status = 'paused' WHERE session_id = ? AND status = 'active'");
            $stmt->bind_param("i", $session_id);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Session paused successfully!";
            } else {
                $error = "Failed to pause session!";
            }
        }
        
        // UPDATE - Resume session (NEW)
        elseif ($_POST['action'] === 'resume_session') {
            $session_id = intval($_POST['session_id']);
            
            $stmt = $conn->prepare("UPDATE sessions SET status = 'active' WHERE session_id = ? AND status = 'paused'");
            $stmt->bind_param("i", $session_id);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $message = "Session resumed successfully!";
            } else {
                $error = "Failed to resume session!";
            }
        }
    }
}

// READ - Get all sessions with filters
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

$where_clause = "1=1";
if ($filter !== 'all') {
    $where_clause .= " AND s.status = '" . $conn->real_escape_string($filter) . "'";
}
if (!empty($search)) {
    $where_clause .= " AND (u.full_name LIKE '%" . $conn->real_escape_string($search) . "%' OR st.station_name LIKE '%" . $conn->real_escape_string($search) . "%')";
}

$sessions = $conn->query("
    SELECT s.*, u.full_name, u.username, u.balance as user_balance, st.station_name, st.station_number, st.hourly_rate
    FROM sessions s
    JOIN users u ON s.user_id = u.user_id
    JOIN stations st ON s.station_id = st.station_id
    WHERE $where_clause
    ORDER BY s.created_at DESC
    LIMIT 50
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Sessions - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Admin Panel</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="manage_users.php">Users</a>
                <a href="manage_stations.php">Stations</a>
                <a href="manage_sessions.php" class="active">Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme"><span id="theme-icon">🌙</span></button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Manage Sessions</h1>
        
        <?php if ($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <div style="display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap;">
                <form method="GET" style="display: flex; gap: 10px; flex: 1;">
                    <select name="filter" onchange="this.form.submit()" style="padding: 10px; border-radius: 8px; border: 2px solid #2a2a2a; background: #0f0f0f; color: #e0e0e0;">
                        <option value="all" <?php echo $filter === 'all' ? 'selected' : ''; ?>>All Sessions</option>
                        <option value="active" <?php echo $filter === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="paused" <?php echo $filter === 'paused' ? 'selected' : ''; ?>>Paused</option>
                        <option value="completed" <?php echo $filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <input type="text" name="search" placeholder="Search customer or station..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 10px; border-radius: 8px; border: 2px solid #2a2a2a; background: #0f0f0f; color: #e0e0e0; flex: 1; min-width: 200px;">
                    <button type="submit" class="btn btn-primary" style="padding: 10px 20px;">🔍 Search</button>
                </form>
            </div>

            <h2>Session List (Total: <?php echo $sessions->num_rows; ?>)</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Balance</th>
                            <th>Station</th>
                            <th>Start Time</th>
                            <th>End Time</th>
                            <th>Duration</th>
                            <th>Amount Due</th>
                            <th>Amount Paid</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($sessions->num_rows > 0): ?>
                            <?php while ($session = $sessions->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?php echo $session['session_id']; ?></td>
                                    <td><?php echo htmlspecialchars($session['full_name']); ?></td>
                                    <td><?php echo format_currency($session['user_balance']); ?></td>
                                    <td>PC <?php echo $session['station_number']; ?> - <?php echo htmlspecialchars($session['station_name']); ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($session['start_time'])); ?></td>
                                    <td><?php echo $session['end_time'] ? date('M d, Y H:i', strtotime($session['end_time'])) : '-'; ?></td>
                                    <td><?php echo $session['duration_minutes'] ? $session['duration_minutes'] . ' min' : '-'; ?></td>
                                    <td><?php echo $session['amount_due'] ? format_currency($session['amount_due']) : '-'; ?></td>
                                    <td><?php echo $session['amount_paid'] ? format_currency($session['amount_paid']) : '-'; ?></td>
                                    <td><span class="badge badge-<?php echo $session['status']; ?>"><?php echo ucfirst($session['status']); ?></span></td>
                                    <td>
                                        <?php if ($session['status'] === 'active'): ?>
                                            <?php
                                            // Calculate current cost
                                            $elapsed = time() - strtotime($session['start_time']);
                                            $current_minutes = round($elapsed / 60);
                                            $estimated_cost = calculate_session_cost($current_minutes, $session['hourly_rate']);
                                            $has_balance = $session['user_balance'] >= $estimated_cost;
                                            ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="end_session">
                                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                                <button type="submit" class="btn btn-success" style="padding: 6px 12px; font-size: 0.9em;" 
                                                    <?php echo !$has_balance ? 'disabled title="Insufficient balance"' : ''; ?>
                                                    onclick="return confirm('End this session?\n\nEstimated cost: <?php echo format_currency($estimated_cost); ?>\nUser balance: <?php echo format_currency($session['user_balance']); ?>')">
                                                    End
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="pause_session">
                                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                                <button type="submit" class="btn btn-warning" style="padding: 6px 12px; font-size: 0.9em;">Pause</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($session['status'] === 'paused'): ?>
                                            <?php
                                            // Calculate current cost for paused session
                                            $elapsed = time() - strtotime($session['start_time']);
                                            $current_minutes = round($elapsed / 60);
                                            $estimated_cost = calculate_session_cost($current_minutes, $session['hourly_rate']);
                                            $has_balance = $session['user_balance'] >= $estimated_cost;
                                            ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="resume_session">
                                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                                <button type="submit" class="btn btn-success" style="padding: 6px 12px; font-size: 0.9em;">Resume</button>
                                            </form>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="end_session">
                                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9em;" 
                                                    <?php echo !$has_balance ? 'disabled title="Insufficient balance"' : ''; ?>
                                                    onclick="return confirm('End this paused session?\n\nEstimated cost: <?php echo format_currency($estimated_cost); ?>\nUser balance: <?php echo format_currency($session['user_balance']); ?>')">
                                                    End
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($session['status'] !== 'completed' && $session['status'] !== 'cancelled'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="cancel_session">
                                                <input type="hidden" name="session_id" value="<?php echo $session['session_id']; ?>">
                                                <button type="submit" class="btn btn-danger" style="padding: 6px 12px; font-size: 0.9em;" onclick="return confirm('Cancel this session? No payment will be charged.')">Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <?php if ($session['status'] === 'completed' || $session['status'] === 'cancelled'): ?>
                                            <span style="color: #999;">No actions</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" style="text-align: center; padding: 40px; color: #999;">No sessions found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>