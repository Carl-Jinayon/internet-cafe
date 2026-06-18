<?php
// Session validation - Include this at the top of protected pages
session_start();

// Include required files
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/functions.php";

// Check if user is logged in
if (!is_logged_in()) {
    redirect("../index.php");
}
?>