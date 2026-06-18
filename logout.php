<?php
// Logout script - destroys session and redirects to login
session_start(); // this is required before you modify or destroy a session
session_unset(); // removes all session variables
session_destroy(); // completely destroys the sessino on the server 
header("Location: index.php");
exit();
?>  