<?php
require_once "../includes/session_check.php";

// Check if user is customer
if (!is_customer()) {
    redirect("../admin/dashboard.php");
}

$user_id = $_SESSION['user_id'];
$error = "";
$success = "";

// Get active session
$active_session = get_active_session($user_id, $conn);

if (!$active_session) {
    redirect("dashboard.php");
}

// Get station details
$stmt = $conn->prepare("SELECT * FROM stations WHERE station_id = ?");
$stmt->bind_param("i", $active_session['station_id']);
$stmt->execute();
$station = $stmt->get_result()->fetch_assoc();

// Calculate current duration and cost
$start_time = strtotime($active_session['start_time']);
$current_time = time();
$duration_minutes = round(($current_time - $start_time) / 60);
$estimated_cost = calculate_session_cost($duration_minutes, $station['hourly_rate']);

// Handle session end
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get current user balance
    $stmt = $conn->prepare("SELECT balance FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $user_data = $stmt->get_result()->fetch_assoc();
    $current_balance = $user_data['balance'];
    
    // Recalculate final cost at payment time
    $final_duration = round((time() - $start_time) / 60);
    $final_cost = calculate_session_cost($final_duration, $station['hourly_rate']);
    
    // Check if user has sufficient balance
    if ($current_balance < $final_cost) {
        $error = "Insufficient balance! You need " . format_currency($final_cost) . " but only have " . format_currency($current_balance) . ". Please contact admin to add balance.";
    } else {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Update session
            $end_time = date('Y-m-d H:i:s');
            $stmt = $conn->prepare("UPDATE sessions SET end_time = ?, duration_minutes = ?, amount_due = ?, amount_paid = ?, status = 'completed' WHERE session_id = ?");
            $stmt->bind_param("siddi", $end_time, $final_duration, $final_cost, $final_cost, $active_session['session_id']);
            $stmt->execute();
            
            // Update station status
            $stmt = $conn->prepare("UPDATE stations SET status = 'available' WHERE station_id = ?");
            $stmt->bind_param("i", $active_session['station_id']);
            $stmt->execute();
            
            // Deduct from user balance
            $stmt = $conn->prepare("UPDATE users SET balance = balance - ? WHERE user_id = ?");
            $stmt->bind_param("di", $final_cost, $user_id);
            $stmt->execute();
            
            // Record payment
            $stmt = $conn->prepare("INSERT INTO payments (user_id, session_id, amount, payment_type, notes) VALUES (?, ?, ?, 'session_payment', 'Session payment - automatic deduction')");
            $stmt->bind_param("iid", $user_id, $active_session['session_id'], $final_cost);
            $stmt->execute();
            
            // Commit transaction
            $conn->commit();
            
            // Update session balance
            $_SESSION['balance'] = $current_balance - $final_cost;
            
            $success = "Session ended successfully! Thank you for gaming with us!";
            
            // Redirect to dashboard after 3 seconds
            header("refresh:3;url=dashboard.php");
        } catch (Exception $e) {
            // Rollback on error
            $conn->rollback();
            $error = "Failed to end session. Please try again or contact admin.";
        }
    }
}

// Get fresh balance from database
$stmt = $conn->prepare("SELECT balance FROM users WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$fresh_balance = $stmt->get_result()->fetch_assoc()['balance'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>End Session - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Internet Cafe</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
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
        <h1>End Gaming Session 🎮</h1>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?> Redirecting to dashboard...</div>
        <?php endif; ?>

        <?php if (!$success): ?>
            <!-- Active Session Display -->
            <div class="timer-display">
                <div class="timer-label">⏱️ Current Session Time</div>
                <div class="timer-value" id="timer-value">00:00:00</div>
                <div class="timer-info">
                    Station: <strong><?php echo htmlspecialchars($station['station_name']); ?> (PC <?php echo $station['station_number']; ?>)</strong><br>
                    Started: <?php echo date('M d, Y h:i A', strtotime($active_session['start_time'])); ?><br>
                    Rate: <?php echo format_currency($station['hourly_rate']); ?>/hour
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="section">
                <h2>💰 Payment Summary <span style="font-size: 0.6em; color: #00ff88;">(Auto-Updating Live)</span></h2>
                
                <div class="card">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
                        <div>
                            <h3 style="color: #00ffff; margin-bottom: 15px;">Session Details</h3>
                            <table style="width: 100%;">
                                <tr>
                                    <td style="padding: 10px 0; color: #888;">Station:</td>
                                    <td style="padding: 10px 0; text-align: right;"><strong><?php echo htmlspecialchars($station['station_name']); ?></strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #888;">Hourly Rate:</td>
                                    <td style="padding: 10px 0; text-align: right;"><strong><?php echo format_currency($station['hourly_rate']); ?></strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #888;">Duration:</td>
                                    <td style="padding: 10px 0; text-align: right;"><strong><span id="duration-minutes"><?php echo $duration_minutes; ?></span> minutes</strong></td>
                                </tr>
                                <tr style="border-top: 2px solid rgba(0, 255, 255, 0.3);">
                                    <td style="padding: 15px 0; color: #00ffff; font-size: 1.2em;"><strong>Total Amount:</strong></td>
                                    <td style="padding: 15px 0; text-align: right; color: #00ffff; font-size: 1.5em;"><strong id="estimated-cost"><?php echo format_currency($estimated_cost); ?></strong></td>
                                </tr>
                            </table>
                        </div>
                        
                        <div>
                            <h3 style="color: #ff00ff; margin-bottom: 15px;">Balance Information</h3>
                            <table style="width: 100%;">
                                <tr>
                                    <td style="padding: 10px 0; color: #888;">Current Balance:</td>
                                    <td style="padding: 10px 0; text-align: right;"><strong id="current-balance"><?php echo format_currency($fresh_balance); ?></strong></td>
                                </tr>
                                <tr>
                                    <td style="padding: 10px 0; color: #888;">Session Cost:</td>
                                    <td style="padding: 10px 0; text-align: right;"><strong id="session-cost-display">- <?php echo format_currency($estimated_cost); ?></strong></td>
                                </tr>
                                <tr style="border-top: 2px solid rgba(255, 0, 255, 0.3);">
                                    <td style="padding: 15px 0; color: #ff00ff; font-size: 1.2em;"><strong>Remaining Balance:</strong></td>
                                    <td style="padding: 15px 0; text-align: right; font-size: 1.5em;">
                                        <strong id="remaining-balance" style="color: <?php echo ($fresh_balance - $estimated_cost) >= 0 ? '#00ff88' : '#ff0080'; ?>">
                                            <?php echo format_currency($fresh_balance - $estimated_cost); ?>
                                        </strong>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div id="balance-status" style="background: <?php echo $fresh_balance >= $estimated_cost ? 'rgba(0, 255, 136, 0.2)' : 'rgba(255, 0, 128, 0.2)'; ?>; padding: 20px; border-radius: 10px; margin-bottom: 20px; text-align: center; border: 2px solid <?php echo $fresh_balance >= $estimated_cost ? '#00ff88' : '#ff0080'; ?>;">
                        <strong style="color: <?php echo $fresh_balance >= $estimated_cost ? '#00ff88' : '#ff0080'; ?>;">
                            <?php echo $fresh_balance >= $estimated_cost ? '✓ Sufficient balance to complete this session' : '⚠️ Insufficient balance! Please contact admin to add balance.'; ?>
                        </strong>
                    </div>

                    <form method="POST" style="text-align: center;">
                        <div class="action-buttons">
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" id="end-session-btn" class="btn btn-danger" <?php echo $fresh_balance < $estimated_cost ? 'disabled' : ''; ?> onclick="return confirmPayment()">
                                End Session & Pay
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="section">
                <h3 style="color: #00ffff;">ℹ️ Important Notes</h3>
                <ul style="line-height: 2; color: #888;">
                    <li>⏱️ The timer and payment amount <strong style="color: #00ffff;">update automatically every second</strong></li>
                    <li>💰 Payment will be automatically deducted from your balance</li>
                    <li>✅ Make sure the displayed amount is correct before confirming</li>
                    <li>📊 Your session will be saved in your history</li>
                    <li>💳 If you need more balance, please contact the admin</li>
                    <li>🔄 The cost increases as time passes - end when ready!</li>
                </ul>
            </div>

            <script src="../js/script.js"></script>
            <script>
                // Start the timer using your working format (milliseconds)
                startTimer(<?php echo strtotime($active_session['start_time']) * 1000; ?>);
                
                // Session data for real-time updates
                const hourlyRate = <?php echo $station['hourly_rate']; ?>;
                const currentBalance = <?php echo $fresh_balance; ?>;
                
                // Update cost and balance every second
                setInterval(function() {
                    // Get current minutes from the duration element (updated by your timer function)
                    const totalMinutes = parseInt(document.getElementById('duration-minutes').textContent);
                    
                    // Calculate cost
                    const cost = (totalMinutes / 60) * hourlyRate;
                    const formattedCost = '₱' + cost.toFixed(2);
                    
                    // Update cost displays
                    document.getElementById('estimated-cost').textContent = formattedCost;
                    document.getElementById('session-cost-display').textContent = '- ' + formattedCost;
                    
                    // Calculate remaining balance
                    const remaining = currentBalance - cost;
                    const formattedRemaining = '₱' + remaining.toFixed(2);
                    
                    // Update remaining balance
                    const remainingElement = document.getElementById('remaining-balance');
                    remainingElement.textContent = formattedRemaining;
                    
                    // Update color based on balance
                    if (remaining >= 0) {
                        remainingElement.style.color = '#00ff88';
                    } else {
                        remainingElement.style.color = '#ff0080';
                    }
                    
                    // Update balance status box and button
                    const statusDiv = document.getElementById('balance-status');
                    const endBtn = document.getElementById('end-session-btn');
                    
                    if (remaining >= 0) {
                        statusDiv.style.background = 'rgba(0, 255, 136, 0.2)';
                        statusDiv.style.borderColor = '#00ff88';
                        statusDiv.innerHTML = '<strong style="color: #00ff88;">✓ Sufficient balance to complete this session</strong>';
                        endBtn.disabled = false;
                        endBtn.style.opacity = '1';
                        endBtn.style.cursor = 'pointer';
                    } else {
                        statusDiv.style.background = 'rgba(255, 0, 128, 0.2)';
                        statusDiv.style.borderColor = '#ff0080';
                        statusDiv.innerHTML = '<strong style="color: #ff0080;">⚠️ Insufficient balance! You need ' + formattedCost + ' but only have ₱' + currentBalance.toFixed(2) + '</strong>';
                        endBtn.disabled = true;
                        endBtn.style.opacity = '0.5';
                        endBtn.style.cursor = 'not-allowed';
                    }
                    
                }, 1000);
                
                // Confirmation with current amount
                function confirmPayment() {
                    const cost = document.getElementById('estimated-cost').textContent;
                    return confirm('Are you sure you want to end this session?\n\nAmount to be deducted: ' + cost + '\n\nThis action cannot be undone.');
                }
            </script>
        <?php endif; ?>
    </div>
</body>
</html>