<?php
session_name("litecord");
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized access"]);
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_picture'])) {
    $target_dir = "../uploads/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = basename($_FILES["profile_picture"]["name"]);
    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $allowed_extensions = ["jpg", "jpeg", "png", "gif"];

    if (!in_array($file_extension, $allowed_extensions)) {
        echo json_encode(["status" => "error", "message" => "Invalid file type. Only JPG, JPEG, PNG & GIF are allowed."]);
        exit();
    }

    // Rename file to avoid conflicts
    $new_file_name = "profile_" . $user_id . "_" . time() . "." . $file_extension;
    $target_file = $target_dir . $new_file_name;

    if (move_uploaded_file($_FILES["profile_picture"]["tmp_name"], $target_file)) {
        // Save relative path to database
        $profile_picture_path = "uploads/" . $new_file_name;
        $sql = "UPDATE users SET profile_picture = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $profile_picture_path, $user_id);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "profile_picture" => $profile_picture_path]);
        } else {
            echo json_encode(["status" => "error", "message" => "Error updating profile picture in database."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Error uploading the file."]);
    }
}
