<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);

$cid = intval($input["conversation_id"] ?? 0);
$uid = intval($input["user_id"] ?? 0);

if (!$cid || !$uid) {
    echo json_encode(["success"=>false]);
    exit;
}

$stmt = $conn->prepare("
    UPDATE chat_messages 
    SET seen = 1
    WHERE conversation_id = ?
    AND sender_id != ?
");
$stmt->bind_param("ii", $cid, $uid);
$stmt->execute();

echo json_encode(["success"=>true]);
?>
