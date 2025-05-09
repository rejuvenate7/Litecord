<?php
session_name("litecord");
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

$userId = $_SESSION['user_id'];

// ✅ Also select the server ID along with the name
$stmt = $conn->prepare("SELECT id, name FROM servers WHERE owner_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

$servers = [];

while ($server = $result->fetch_assoc()) {
    $servers[] = [
        "id" => $server['id'],
        "name" => $server['name']
    ];
}

// ✅ Return both id and name for each server
echo json_encode(["status" => "success", "servers" => $servers]);
