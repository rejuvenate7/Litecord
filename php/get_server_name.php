<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->channel_id)) {
  $channel_id = $data->channel_id;

  // Query to get the server name based on the channel ID
  $stmt = $conn->prepare("
        SELECT servers.name 
        FROM servers 
        INNER JOIN channels ON servers.id = channels.server_id 
        WHERE channels.id = ?
    ");
  $stmt->bind_param("i", $channel_id);
  $stmt->execute();
  $stmt->bind_result($server_name);

  if ($stmt->fetch()) {
    echo json_encode(["server_name" => $server_name]);
  } else {
    echo json_encode(["error" => "Server not found"]);
  }

  $stmt->close();
  $conn->close();
} else {
  echo json_encode(["error" => "No channel ID provided"]);
}
