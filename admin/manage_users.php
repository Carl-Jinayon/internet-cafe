<?php
require_once "../includes/session_check.php";

// Check if user is admin
if (!is_admin()) {
    redirect("../customer/dashboard.php");
}

$message = "";
$error = "";

// Handle user actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_balance') {
            $user_id = intval($_POST['user_id']);
            $amount = floatval($_POST['amount']);
            
            if ($amount > 0) {
                $stmt = $conn->prepare("UPDATE users SET balance = balance + ? WHERE user_id = ?");
                $stmt->bind_param("di", $amount, $user_id);
                
                if ($stmt->execute()) {
                    // Record payment
                    $stmt = $conn->prepare("INSERT INTO payments (user_id, amount, payment_type, notes) VALUES (?, ?, 'load_balance', 'Balance added by admin')");
                    $stmt->bind_param("id", $user_id, $amount);
                    $stmt->execute();
                    
                    $message = "Balance added successfully!";
                } else {
                    $error = "Failed to add balance!";
                }
            } else {
                $error = "Amount must be greater than 0!";
            }
        } elseif ($_POST['action'] === 'delete_user') {
            $user_id = intval($_POST['user_id']);
            
            // Check if user has active sessions
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sessions WHERE user_id = ? AND status = 'active'");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            
            if ($count > 0) {
                $error = "Cannot delete user with active sessions!";
            } else {
                $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND user_type = 'customer'");
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $message = "User deleted successfully!";
                } else {
                    $error = "Failed to delete user!";
                }
            }
        }
    }
}

// Get all customers with their session count
$customers = $conn->query("
    SELECT u.*, 
           COUNT(s.session_id) as total_sessions,
           SUM(CASE WHEN s.status = 'active' THEN 1 ELSE 0 END) as active_sessions
    FROM users u
    LEFT JOIN sessions s ON u.user_id = s.user_id
    WHERE u.user_type = 'customer'
    GROUP BY u.user_id
    ORDER BY u.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Admin Panel</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="manage_users.php" class="active">Users</a>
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
        <h1>Manage Users</h1>
        
        <?php if ($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h2>Customer List</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Balance</th>
                            <th>Sessions</th>
                            <th>Active</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($customer = $customers->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $customer['user_id']; ?></td>
                                <td><?php echo htmlspecialchars($customer['username']); ?></td>
                                <td><?php echo htmlspecialchars($customer['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($customer['email']); ?></td>
                                <td><?php echo htmlspecialchars($customer['phone'] ?? '-'); ?></td>
                                <td><?php echo format_currency($customer['balance']); ?></td>
                                <td><?php echo $customer['total_sessions']; ?></td>
                                <td><?php echo $customer['active_sessions']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($customer['created_at'])); ?></td>
                                <td>
                                    <button onclick="showModal('balance-modal-<?php echo $customer['user_id']; ?>')" class="btn btn-success" style="padding: 8px 15px; margin: 2px;">Add Balance</button>
                                    
                                    <?php if ($customer['active_sessions'] == 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="user_id" value="<?php echo $customer['user_id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 8px 15px; margin: 2px;" onclick="return confirm('Are you sure you want to delete this user?')">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <!-- Balance Modal -->
                            <div id="balance-modal-<?php echo $customer['user_id']; ?>" class="modal">
                                <div class="modal-content">
                                    <span class="modal-close" onclick="hideModal('balance-modal-<?php echo $customer['user_id']; ?>')">&times;</span>
                                    <h2>Add Balance</h2>
                                    <p>Customer: <strong><?php echo htmlspecialchars($customer['full_name']); ?></strong></p>
                                    <p>Current Balance: <strong><?php echo format_currency($customer['balance']); ?></strong></p>
                                    
                                    <form method="POST">
                                        <input type="hidden" name="action" value="add_balance">
                                        <input type="hidden" name="user_id" value="<?php echo $customer['user_id']; ?>">
                                        <div class="form-group">
                                            <input type="number" name="amount" placeholder="Amount to add" step="0.01" min="1" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Add Balance</button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>