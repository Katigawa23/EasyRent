<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include "../api/db.php";

$conversation_id = intval($_GET["conversation_id"]);
$listing_id = intval($_GET["listing_id"]);

if (!$conversation_id || !$listing_id) {
    echo json_encode(["sent" => false]);
    exit;
}

// Check if a property_preview message for this listing exists
$sql = $conn->prepare("
    SELECT COUNT(*) as cnt 
    FROM chat_messages 
    WHERE conversation_id = ? AND type = 'property_preview' AND JSON_EXTRACT(message, '$.title') = ?
");
$titleQuery = $conn->prepare("SELECT title FROM listings WHERE id=? LIMIT 1");
$titleQuery->bind_param("i", $listing_id);
$titleQuery->execute();
$titleRes = $titleQuery->get_result()->fetch_assoc();
$title = $titleRes["title"];

$sql->bind_param("is", $conversation_id, $title);
$sql->execute();
$result = $sql->get_result()->fetch_assoc();

echo json_encode(["sent" => $result["cnt"] > 0]);
