<?php
session_name("litecord");
session_start();
session_unset(); // Unset all session variables
session_destroy(); // Destroy the session
header("Location: ../index.php"); // Redirect to the login page or home page
exit();
