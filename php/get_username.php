<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));
$user_id = $data->user_id ?? null;

if (!$user_id) {
  echo "";
  exit;
}

$stmt = $conn->prepare("SELECT username FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id); // Correct: "i" for integer
$stmt->execute();
$stmt->bind_result($username);
$stmt->fetch();
$stmt->close();

echo $username;
