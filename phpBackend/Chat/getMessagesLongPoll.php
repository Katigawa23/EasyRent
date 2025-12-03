<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$conversation_id = intval($_GET["conversation_id"] ?? 0);
$last_id = intval($_GET["last_id"] ?? 0);

if (!$conversation_id) {
    echo json_encode(["success"=>false, "messages"=>[]]);
    exit;
}

$start = time();
$timeout = 25;

while (true) {
    if (time() - $start > $timeout) {
        echo json_encode(["messages" => []]);
        exit;
    }

$stmt = $conn->prepare("
    SELECT m.id, m.conversation_id, m.sender_id, m.message, m.created_at, m.seen, m.type,
           u.first_name, u.last_name
    FROM chat_messages m
    LEFT JOIN users u ON u.id = m.sender_id
    WHERE m.conversation_id = ?
      AND m.id > ?
    ORDER BY m.id ASC
");

    $stmt->bind_param("ii", $conversation_id, $last_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $messages = [];
        while ($row = $res->fetch_assoc()) {
           $messages[] = [
    "id" => $row["id"],
    "sender_id" => $row["sender_id"],
    "message" => $row["message"],
    "created_at" => $row["created_at"],
    "seen" => $row["seen"],
    "type" => $row["type"], // <-- add this
    "sender_name" => $row["first_name"] . " " . $row["last_name"]
];

        }

        echo json_encode(["messages" => $messages]);
        exit;
    }

    usleep(300000); 
}
?>
