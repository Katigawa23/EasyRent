<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");

include("../api/db.php");

$user_id = intval($_GET["user_id"] ?? 0);
if (!$user_id) {
    echo json_encode(["success"=>false,"message"=>"Missing user_id"]);
    exit;
}

$sql = "
SELECT 
    c.id AS conversation_id,
    c.tenant_id,
    c.landlord_id,

    -- Get the other participant
    CASE 
        WHEN c.tenant_id = ? THEN c.landlord_id
        ELSE c.tenant_id
    END AS other_id,

    u.first_name, 
    u.last_name,
    CONCAT(u.first_name, ' ', u.last_name) AS other_name,
    u.email,


    -- last message
    m.message AS last_message,
    m.created_at AS last_time

FROM chat_conversations c

LEFT JOIN (
    SELECT conversation_id, message, created_at
    FROM chat_messages
    WHERE (conversation_id, id) IN (
        SELECT conversation_id, MAX(id)
        FROM chat_messages
        GROUP BY conversation_id
    )
) m ON m.conversation_id = c.id

LEFT JOIN users u 
  ON u.id = CASE 
                WHEN c.tenant_id = ? THEN c.landlord_id
                ELSE c.tenant_id
            END

WHERE c.tenant_id = ? OR c.landlord_id = ?
ORDER BY m.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$res = $stmt->get_result();

$convos = [];
while ($row = $res->fetch_assoc()) $convos[] = $row;

// Update online heartbeat
$conn->query("UPDATE users SET last_activity = NOW() WHERE id=$user_id");

echo json_encode(["success" => true, "conversations" => $convos]);
?>
