<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Content-Type: application/json");

include("../api/db.php");

$user_id = intval($_GET["user_id"] ?? 0);
if (!$user_id) {
    echo json_encode(["success" => false, "message" => "Missing user_id"]);
    exit;
}

$sql = "
SELECT 
    c.id AS conversation_id,
    c.tenant_id,
    c.landlord_id,

    CASE 
        WHEN c.tenant_id = ? THEN c.landlord_id
        ELSE c.tenant_id
    END AS other_id,

    u.first_name,
    u.last_name,
    CONCAT(u.first_name, ' ', u.last_name) AS other_name,
    u.email,

    m.message AS last_message,
    m.created_at AS last_time,

    (
        SELECT COUNT(*) 
        FROM chat_messages cm 
        WHERE cm.conversation_id = c.id 
          AND cm.seen = 0 
          AND cm.sender_id != ?
    ) AS unread_count

FROM chat_conversations c

LEFT JOIN users u
  ON u.id = CASE 
                WHEN c.tenant_id = ? THEN c.landlord_id
                ELSE c.tenant_id
            END

LEFT JOIN (
    SELECT conversation_id, message, created_at
    FROM chat_messages
    WHERE (conversation_id, id) IN (
        SELECT conversation_id, MAX(id)
        FROM chat_messages
        GROUP BY conversation_id
    )
) m ON m.conversation_id = c.id

WHERE 
    (c.tenant_id = ? AND c.deleted_by_tenant = 0)
    OR 
    (c.landlord_id = ? AND c.deleted_by_landlord = 0)


-- 🔥 FIX: Remove duplicate conversations
GROUP BY 
    LEAST(c.tenant_id, c.landlord_id),
    GREATEST(c.tenant_id, c.landlord_id)

ORDER BY m.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiiii", 
    $user_id, 
    $user_id, 
    $user_id, 
    $user_id, 
    $user_id
);
$stmt->execute();
$res = $stmt->get_result();

$conversations = [];
while ($row = $res->fetch_assoc()) {
    $conversations[] = $row;
}

// update activity
$conn->query("UPDATE users SET last_activity = NOW() WHERE id=$user_id");

echo json_encode(["success" => true, "conversations" => $conversations]);
