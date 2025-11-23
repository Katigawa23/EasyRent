<?php
include "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$user_id = $data["user_id"];

$stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while ($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode([
  "success" => true,
  "data" => $notifications
]);
