<?php
require 'db.php';

$data = json_decode(file_get_contents("php://input"));
$channel_id = $data->channel_id ?? null;

if (!$channel_id) {
  echo json_encode(["error" => "Missing channel_id"]);
  exit;
}

$stmt = $conn->prepare("SELECT server_id FROM channels WHERE id = ?");
$stmt->bind_param("i", $channel_id);
$stmt->execute();
$stmt->bind_result($server_id);
$stmt->fetch();
$stmt->close();

echo json_encode(["server_id" => $server_id]);
