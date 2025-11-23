<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

include "db.php";

// Get JSON data
$data = json_decode(file_get_contents("php://input"), true);
$user_id = isset($data['user_id']) ? (int)$data['user_id'] : 0;

// Default safety check
if ($user_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Missing or invalid user_id"
    ]);
    exit;
}

// ✅ Only fetch listings belonging to this user
$sql = "SELECT * FROM listings WHERE user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$listings = [];

while ($row = $result->fetch_assoc()) {
    $row['amenities'] = json_decode($row['amenities']);
    $row['availability'] = json_decode($row['availability']);
    $row['images'] = json_decode($row['images']);

    // Map DB column `brgy` to frontend field `barangay`
    if (isset($row['brgy'])) {
        $row['barangay'] = $row['brgy'];
    }

    // Fix image URLs
 // Fix image URLs
if (is_array($row['images'])) {
    foreach ($row['images'] as &$img) {
        if (strpos($img, 'http') !== 0) {
            // Ensure proper base URL
            $img = "http://localhost/THESIS_SYSTEM/phpBackend/uploads/" . basename($img);
        }
    }
}


    $listings[] = $row;
}

echo json_encode([
    "success" => true,
    "listings" => $listings
]);

$stmt->close();
$conn->close();
?>
