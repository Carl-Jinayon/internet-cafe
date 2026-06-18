<?php
require_once "../includes/session_check.php";

// Check if user is admin
if (!is_admin()) {
    redirect("../customer/dashboard.php");
}

$message = "";
$error = "";

// Handle station actions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add_station') {
            $station_name = sanitize_input($_POST['station_name']);
            $station_number = intval($_POST['station_number']);
            $specs = sanitize_input($_POST['specs']);
            $hourly_rate = floatval($_POST['hourly_rate']);
            
            // Check if station number exists
            $stmt = $conn->prepare("SELECT station_id FROM stations WHERE station_number = ?");
            $stmt->bind_param("i", $station_number);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Station number already exists!";
            } else {
                $stmt = $conn->prepare("INSERT INTO stations (station_name, station_number, specs, hourly_rate) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("sisd", $station_name, $station_number, $specs, $hourly_rate);
                
                if ($stmt->execute()) {
                    $message = "Station added successfully!";
                } else {
                    $error = "Failed to add station!";
                }
            }
        } elseif ($_POST['action'] === 'update_station') {
            $station_id = intval($_POST['station_id']);
            $station_name = sanitize_input($_POST['station_name']);
            $specs = sanitize_input($_POST['specs']);
            $hourly_rate = floatval($_POST['hourly_rate']);
            $status = sanitize_input($_POST['status']);
            
            $stmt = $conn->prepare("UPDATE stations SET station_name = ?, specs = ?, hourly_rate = ?, status = ? WHERE station_id = ?");
            $stmt->bind_param("ssdsi", $station_name, $specs, $hourly_rate, $status, $station_id);
            
            if ($stmt->execute()) {
                $message = "Station updated successfully!";
            } else {
                $error = "Failed to update station!";
            }
        } elseif ($_POST['action'] === 'delete_station') {
            $station_id = intval($_POST['station_id']);
            
            // Check if station has active sessions
            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM sessions WHERE station_id = ? AND status = 'active'");
            $stmt->bind_param("i", $station_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $count = $result->fetch_assoc()['count'];
            
            if ($count > 0) {
                $error = "Cannot delete station with active sessions!";
            } else {
                $stmt = $conn->prepare("DELETE FROM stations WHERE station_id = ?");
                $stmt->bind_param("i", $station_id);
                
                if ($stmt->execute()) {
                    $message = "Station deleted successfully!";
                } else {
                    $error = "Failed to delete station!";
                }
            }
        }
    }
}

// Get all stations
$stations = $conn->query("
    SELECT s.*, 
           COUNT(sess.session_id) as total_sessions,
           SUM(CASE WHEN sess.status = 'active' THEN 1 ELSE 0 END) as active_sessions
    FROM stations s
    LEFT JOIN sessions sess ON s.station_id = sess.station_id
    GROUP BY s.station_id
    ORDER BY s.station_number
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Stations - Internet Cafe</title>
    <link rel="stylesheet" href="../css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">🎮 Admin Panel</div>
            <div class="nav-links">
                <a href="dashboard.php">Dashboard</a>
                <a href="manage_users.php">Users</a>
                <a href="manage_stations.php" class="active">Stations</a>
                <a href="manage_sessions.php">Sessions</a>
                <a href="../logout.php">Logout</a>
                <button onclick="toggleTheme()" class="theme-toggle-btn" id="theme-btn" title="Switch Theme">
                    <span id="theme-icon">🌙</span>
                </button>
            </div>
        </div>
    </nav>

    <div class="container">
        <h1>Manage Stations</h1>
        
        <?php if ($message): ?>
            <div class="success-message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <button onclick="showModal('add-station-modal')" class="btn btn-primary" style="margin-bottom: 20px;">➕ Add New Station</button>
            
            <h2>Station List</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>PC #</th>
                            <th>Station Name</th>
                            <th>Specifications</th>
                            <th>Hourly Rate</th>
                            <th>Status</th>
                            <th>Total Sessions</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($station = $stations->fetch_assoc()): ?>
                            <tr>
                                <td><strong>PC <?php echo $station['station_number']; ?></strong></td>
                                <td><?php echo htmlspecialchars($station['station_name']); ?></td>
                                <td><?php echo htmlspecialchars($station['specs']); ?></td>
                                <td><?php echo format_currency($station['hourly_rate']); ?></td>
                                <td><span class="badge badge-<?php echo $station['status']; ?>"><?php echo ucfirst($station['status']); ?></span></td>
                                <td><?php echo $station['total_sessions']; ?></td>
                                <td>
                                    <button onclick="showModal('edit-modal-<?php echo $station['station_id']; ?>')" class="btn btn-warning" style="padding: 8px 15px; margin: 2px;">Edit</button>
                                    
                                    <?php if ($station['active_sessions'] == 0): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_station">
                                            <input type="hidden" name="station_id" value="<?php echo $station['station_id']; ?>">
                                            <button type="submit" class="btn btn-danger" style="padding: 8px 15px; margin: 2px;" onclick="return confirm('Are you sure?')">Delete</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <!-- Edit Modal -->
                            <div id="edit-modal-<?php echo $station['station_id']; ?>" class="modal">
                                <div class="modal-content">
                                    <span class="modal-close" onclick="hideModal('edit-modal-<?php echo $station['station_id']; ?>')">&times;</span>
                                    <h2>Edit Station</h2>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="update_station">
                                        <input type="hidden" name="station_id" value="<?php echo $station['station_id']; ?>">
                                        <div class="form-group">
                                            <label>Station Name:</label>
                                            <input type="text" name="station_name" value="<?php echo htmlspecialchars($station['station_name']); ?>" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Specifications:</label>
                                            <textarea name="specs" rows="3" required><?php echo htmlspecialchars($station['specs']); ?></textarea>
                                        </div>
                                        <div class="form-group">
                                            <label>Hourly Rate (₱):</label>
                                            <input type="number" name="hourly_rate" value="<?php echo $station['hourly_rate']; ?>" step="0.01" min="1" required>
                                        </div>
                                        <div class="form-group">
                                            <label>Status:</label>
                                            <select name="status" required>
                                                <option value="available" <?php echo $station['status'] == 'available' ? 'selected' : ''; ?>>Available</option>
                                                <option value="occupied" <?php echo $station['status'] == 'occupied' ? 'selected' : ''; ?>>Occupied</option>
                                                <option value="maintenance" <?php echo $station['status'] == 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Update Station</button>
                                    </form>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Add Station Modal -->
    <div id="add-station-modal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="hideModal('add-station-modal')">&times;</span>
            <h2>Add New Station</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add_station">
                <div class="form-group">
                    <label>Station Name:</label>
                    <input type="text" name="station_name" placeholder="e.g., Gaming PC 1" required>
                </div>
                <div class="form-group">
                    <label>Station Number:</label>
                    <input type="number" name="station_number" placeholder="e.g., 1" min="1" required>
                </div>
                <div class="form-group">
                    <label>Specifications:</label>
                    <textarea name="specs" rows="3" placeholder="e.g., Intel i7, RTX 3060, 16GB RAM" required></textarea>
                </div>
                <div class="form-group">
                    <label>Hourly Rate (₱):</label>
                    <input type="number" name="hourly_rate" placeholder="e.g., 25.00" step="0.01" min="1" required>
                </div>
                <button type="submit" class="btn btn-primary">Add Station</button>
            </form>
        </div>
    </div>

    <script src="../js/script.js"></script>
</body>
</html>