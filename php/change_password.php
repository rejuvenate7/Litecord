<?php
session_name("litecord");
session_start();
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

if (!empty($data->currentPassword) && !empty($data->newPassword)) {
    $userId = $_SESSION['user_id'];
    $currentPassword = $data->currentPassword;
    $newPassword = $data->newPassword;

    // Fetch current hashed password from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($hashedPassword);
        $stmt->fetch();

        // Verify current password
        if (password_verify($currentPassword, $hashedPassword)) {
            // Hash new password
            $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

            // Update password in database
            $updateStmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updateStmt->bind_param("si", $newHashedPassword, $userId);

            if ($updateStmt->execute()) {
                echo json_encode(["status" => "success", "message" => "Password changed successfully"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to update password"]);
            }

            $updateStmt->close();
        } else {
            echo json_encode(["status" => "error", "message" => "Incorrect current password"]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "User not found"]);
    }

    $stmt->close();
} else {
    echo json_encode(["status" => "error", "message" => "Missing current or new password"]);
}
