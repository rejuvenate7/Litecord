<?php
session_name("litecord");
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Not logged in"]);
    exit();
}

$userId = $_SESSION['user_id'];

// Get servers the user is a member of
$stmt = $conn->prepare("
    SELECT s.id AS server_id, s.name AS server_name
    FROM servers s
    JOIN server_members sm ON sm.server_id = s.id
    WHERE sm.user_id = ?
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$serverResult = $stmt->get_result();

$servers = [];

while ($server = $serverResult->fetch_assoc()) {
    $serverId = $server['server_id'];

    // Get text channels for each server
    $stmtChannels = $conn->prepare("
        SELECT id AS channel_id, name AS channel_name, type
        FROM channels
        WHERE server_id = ?
    ");
    $stmtChannels->bind_param("i", $serverId);
    $stmtChannels->execute();
    $channelResult = $stmtChannels->get_result();

    $channels = [];
    while ($channel = $channelResult->fetch_assoc()) {
        $channels[] = $channel;
    }

    // Add channels to the server object
    $server['channels'] = $channels;
    $servers[] = $server;
}

echo json_encode(["status" => "success", "servers" => $servers]);
