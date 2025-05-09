<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->username) && !empty($data->password)) {
    $username = htmlspecialchars($data->username);
    $password = password_hash($data->password, PASSWORD_BCRYPT); // Secure password hashing
    $profilePicture = !empty($data->profilePicture) ? htmlspecialchars($data->profilePicture) : null;

    $stmt = $conn->prepare("INSERT INTO users (username, password, profile_picture) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $password, $profilePicture);

    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Username already exists."]);
    }
}
