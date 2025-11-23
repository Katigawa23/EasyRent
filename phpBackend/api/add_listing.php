<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include "db.php";

$data = json_decode(file_get_contents("php://input"), true);

// --- Validate required fields ---
$required = ['user_id', 'type', 'barangay', 'street', 'house_no', 'postal_code', 'title', 'description', 'price', 'rental_duration'];
foreach ($required as $field) {
    if (!isset($data[$field]) || $data[$field] === '') {
        echo json_encode([
            "success" => false,
            "message" => "Missing or empty field: $field"
        ]);
        exit;
    }
}

$user_id = (int)$data['user_id'];
$type = trim($data['type']);
$brgy = trim($data['barangay']);
$street = trim($data['street']);
$house_no = trim($data['house_no']);
$floor_unit = isset($data['floor_unit']) ? trim($data['floor_unit']) : '';
$postal_code = trim($data['postal_code']);
$amenities = isset($data['amenities']) ? json_encode($data['amenities'], JSON_UNESCAPED_UNICODE) : json_encode([]);
$title = trim($data['title']);
$description = trim($data['description']);
$price = (float)$data['price'];
$rental_duration = trim($data['rental_duration']);
$availability = isset($data['availability']) ? json_encode($data['availability'], JSON_UNESCAPED_UNICODE) : json_encode([]);
$images = isset($data['images']) ? json_encode($data['images'], JSON_UNESCAPED_UNICODE) : json_encode([]);
$admin_id = isset($data['admin_id']) && $data['admin_id'] !== '' ? (int)$data['admin_id'] : null;


$sql = "INSERT INTO listings (
    user_id, type, brgy, street, house_no, floor_unit, postal_code,
    amenities, title, description, price, rental_duration, availability, images, admin_id
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(["success" => false, "message" => "Prepare failed: " . $conn->error]);
    exit;
}

$stmt->bind_param(
    "isssssssssdsssi",
    $user_id,
    $type,
    $brgy,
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
    $admin_id
);

if ($stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Listing added successfully",
        "listing_id" => $conn->insert_id
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Database error: " . $stmt->error
    ]);
}

$stmt->close();
$conn->close();
?>
