<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$conversation_id = intval($_GET["conversation_id"] ?? 0);
$user_id = intval($_GET["user_id"] ?? 0);

if (!$conversation_id) {
    echo json_encode(["success"=>false,"message"=>"Missing conversation_id"]);
    exit;
}

$stmt = $conn->prepare("
    SELECT m.*, u.first_name, u.last_name
    FROM chat_messages m
    JOIN users u ON u.id = m.sender_id
    WHERE m.conversation_id = ?
    ORDER BY m.created_at ASC
");
$stmt->bind_param("i", $conversation_id);
$stmt->execute();
$res = $stmt->get_result();

$messages = [];
while ($row = $res->fetch_assoc()) {
    $messages[] = [
        "id" => $row["id"],
        "sender_id" => $row["sender_id"],
        "message" => $row["message"],
        "created_at" => $row["created_at"],
        "seen" => $row["seen"],
        "sender_name" => $row["first_name"] . " " . $row["last_name"]
    ];
}

if ($user_id) {
    $conn->query("UPDATE users SET last_activity = NOW() WHERE id=$user_id");
}

echo json_encode(["success"=>true, "messages"=>$messages]);
?>
