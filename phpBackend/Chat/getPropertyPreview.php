<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: *");
header("Content-Type: application/json");

include "../api/db.php";

$conversation_id = intval($_POST["conversation_id"]);
$sender_id = intval($_POST["sender_id"]);
$listing_id = intval($_POST["listing_id"]);

if (!$conversation_id || !$sender_id || !$listing_id) {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
    exit;
}

// Fetch property info
$q = $conn->prepare("SELECT id, title, price, brgy AS barangay, images, type 
                     FROM listings WHERE id = ? LIMIT 1");
$q->bind_param("i", $listing_id);
$q->execute();
$property = $q->get_result()->fetch_assoc();

if (!$property) {
    echo json_encode(["success" => false, "message" => "Property not found"]);
    exit;
}

// Decode images JSON
$imgs = json_decode($property["images"], true);
$firstImg = null;
if (is_array($imgs) && count($imgs) > 0) {
    $firstImg = "http://localhost/THESIS_SYSTEM/phpBackend/uploads/" . basename($imgs[0]);
}

// Prepare JSON for chat
$previewJson = json_encode([
    "id"        => $property['id'],
    "image"     => $firstImg,
    "title"     => $property["title"],
    "type"      => $property["type"],
    "price"     => $property["price"],
    "barangay"  => $property["barangay"]
]);

// Insert into chat as property preview
$sql = $conn->prepare("
    INSERT INTO chat_messages (conversation_id, sender_id, message, type)
    VALUES (?, ?, ?, 'property_preview')
");
$sql->bind_param("iis", $conversation_id, $sender_id, $previewJson);
$sql->execute();

echo json_encode(["success" => true]);
