<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->username)) {
  $username = $data->username;

  // Ensure the user exists by checking the username
  $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
  $stmt->bind_param("s", $username);  // Use "s" for string
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows == 1) {
    // Fetch the user's ID
    $stmt->bind_result($userId);
    $stmt->fetch();

    echo $userId;  // Return the user ID as a plain integer
  } else {
    echo 0;  // Return 0 or null if no user found
  }
}
