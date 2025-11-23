<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$input = json_decode(file_get_contents("php://input"), true);

$conversation_id = intval($input["conversation_id"] ?? 0);
$sender_id = intval($input["sender_id"] ?? 0);
$message = trim($input["message"] ?? "");

if (!$conversation_id || !$sender_id || $message == "") {
    echo json_encode(["success"=>false,"message"=>"Missing fields"]);
    exit;
}

$stmt = $conn->prepare("
    INSERT INTO chat_messages (conversation_id, sender_id, message)
    VALUES (?, ?, ?)
");
$stmt->bind_param("iis", $conversation_id, $sender_id, $message);
$stmt->execute();

echo json_encode([
    "success"=>true,
    "message_id"=>$conn->insert_id,
    "created_at"=>date("Y-m-d H:i:s")
]);
?>
