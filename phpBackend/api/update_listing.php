<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

include_once("db.php");

$data = json_decode(file_get_contents("php://input"), true);
file_put_contents("debug_update_log.txt", print_r($data, true));

if (!$data) {
    echo json_encode(["success" => false, "message" => "No input data received."]);
    exit;
}

$id = intval($data["id"] ?? 0);
$user_id = intval($data["user_id"] ?? 0);

if ($id <= 0 || $user_id <= 0) {
    echo json_encode(["success" => false, "message" => "Invalid ID or User ID."]);
    exit;
}

$type = trim($data["type"] ?? "");
$barangay = trim($data["barangay"] ?? "");
$street = trim($data["street"] ?? "");
$house_no = trim($data["house_no"] ?? "");
$floor_unit = trim($data["floor_unit"] ?? "");
$postal_code = trim($data["postal_code"] ?? "");
$amenities = isset($data["amenities"]) ? json_encode($data["amenities"], JSON_UNESCAPED_UNICODE) : json_encode([]);
$title = trim($data["title"] ?? "");
$description = trim($data["description"] ?? "");
$price = floatval($data["price"] ?? 0);
$rental_duration = trim($data["rental_duration"] ?? "");
$availability = isset($data["availability"]) ? json_encode($data["availability"], JSON_UNESCAPED_UNICODE) : json_encode([]);
$images = isset($data["images"]) ? json_encode($data["images"], JSON_UNESCAPED_UNICODE) : json_encode([]);

// Prepare SQL query
$sql = "UPDATE listings 
        SET type=?, brgy=?, street=?, house_no=?, floor_unit=?, postal_code=?, 
            amenities=?, title=?, description=?, price=?, rental_duration=?, availability=?, images=?
        WHERE id=? AND user_id=?";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param(
    "sssssssssdssssi",
    $type,
    $barangay,
    $street,
    $house_no,
    $floor_unit,
    $postal_code,
    $amenities,
    $title,
    $description,
    $price,
    $rental_duration,
    $availability,
    $images,
    $id,
    $user_id
);

if ($stmt->execute()) {
    if ($stmt->affected_rows > 0) {
        echo json_encode(["success" => true, "message" => "Listing updated successfully."]);
    } else {
        echo json_encode(["success" => false, "message" => "No rows updated. Check if data is the same or ID/user_id mismatch."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Database error: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>
