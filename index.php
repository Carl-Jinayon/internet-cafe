<?php
session_start();
require_once "config/database.php";
require_once "includes/functions.php";

// Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        redirect("admin/dashboard.php");
    } else {
        redirect("customer/dashboard.php");
    }
}

$error = "";

// Handle login form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = sanitize_input($_POST["username"]); // this clears the input of the username and stores it into a variable
    $password = $_POST["password"]; // this stores a password to a variable named password
    
    //checks if the username and password is not empty
    if (!empty($username) && !empty($password)) {
        // Prepare statement to prevent SQL injection
        $stmt = $conn->prepare("SELECT user_id, username, password, full_name, user_type, balance FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Verify password
            if (password_verify($password, $user["password"])) {
                // Set session variables
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["username"] = $user["username"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["user_type"] = $user["user_type"];
                $_SESSION["balance"] = $user["balance"];
                
                // Redirect based on user type
                if ($user["user_type"] === "admin") {
                    redirect("admin/dashboard.php");
                } else {
                    redirect("customer/dashboard.php");
                }
            } else {
                $error = "Invalid username or password!";
            }
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Please fill in all fields!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Internet Cafe System</title>
    <link rel="stylesheet" href="css/cyberpunk-theme.css" id="theme-stylesheet">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-box">
            <div class="logo">🎮</div>
            <h1>Internet Cafe System</h1>
            <p class="subtitle">Login to continue</p>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" name="username" placeholder="Username" required>
                </div>
                <div class="form-group">
                    <input type="password" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <p class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </p>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>