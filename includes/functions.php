<?php
// Helper functions for the entire system

/**
 * Sanitize user input to prevent XSS attacks
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Redirect to another page
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION["user_id"]);
}

/**
 * Check if user is admin
 */
function is_admin() {
    return isset($_SESSION["user_type"]) && $_SESSION["user_type"] === "admin";
}

/**
 * Check if user is customer
 */
function is_customer() {
    return isset($_SESSION["user_type"]) && $_SESSION["user_type"] === "customer";
}

/**
 * Calculate session cost based on duration and hourly rate
 */
function calculate_session_cost($minutes, $hourly_rate) {
    return round(($minutes / 60) * $hourly_rate, 2);
}

/**
 * Format currency with peso sign
 */
function format_currency($amount) {
    return "₱" . number_format($amount, 2);
}

/**
 * Get time elapsed from datetime
 */
function time_elapsed($datetime) {
    $timestamp = strtotime($datetime);
    $current = time();
    $diff = $current - $timestamp;
    
    if ($diff < 60) return $diff . " seconds ago";
    if ($diff < 3600) return floor($diff / 60) . " minutes ago";
    if ($diff < 86400) return floor($diff / 3600) . " hours ago";
    return floor($diff / 86400) . " days ago";
}

/**
 * Get active session for a user
 */
function get_active_session($user_id, $conn) {
    $stmt = $conn->prepare("SELECT * FROM sessions WHERE user_id = ? AND status = 'active' LIMIT 1");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

/**
 * Update station status
 */
function update_station_status($station_id, $status, $conn) {
    $stmt = $conn->prepare("UPDATE stations SET status = ? WHERE station_id = ?");
    $stmt->bind_param("si", $status, $station_id);
    return $stmt->execute();
}
?>