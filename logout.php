<?php
// Logout script - destroys session and redirects to login
session_start();
session_unset();
session_destroy();
header("Location: index.php");
exit();
?>