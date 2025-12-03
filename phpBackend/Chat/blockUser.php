<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);
$blocker_id = intval($input['blocker_id'] ?? 0);
$blocked_id = intval($input['blocked_id'] ?? 0);

if (!$blocker_id || !$blocked_id) {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
    exit;
}

// Check if already blocked
$res = $conn->query("SELECT * FROM user_blocks WHERE blocker_id=$blocker_id AND blocked_id=$blocked_id");
if ($res->num_rows > 0) {
    // Unblock
    $conn->query("DELETE FROM user_blocks WHERE blocker_id=$blocker_id AND blocked_id=$blocked_id");
    echo json_encode(["success" => true, "status" => "unblocked"]);
    exit;
}

// Block user
$stmt = $conn->prepare("INSERT INTO user_blocks (blocker_id, blocked_id) VALUES (?, ?)");
$stmt->bind_param("ii", $blocker_id, $blocked_id);
$stmt->execute();

echo json_encode(["success" => true, "status" => "blocked"]);
?>
