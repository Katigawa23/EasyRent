<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET");
header("Content-Type: application/json");

include "db.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(["success" => false, "message" => "Missing or invalid ID"]);
    exit;
}

$id = intval($_GET['id']);

$sql = "SELECT 
            l.*, 
            u.first_name, 
            u.last_name, 
            u.email AS owner_email, 
            u.contact AS owner_contact
        FROM listings l
        LEFT JOIN users u ON l.user_id = u.id
        WHERE l.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {

    // ADD THIS
    $row['owner_id'] = $row['user_id'];   // required for messaging

    // Full name
    $row['owner_fullname'] = trim($row['first_name'] . ' ' . $row['last_name']);

    // Decode JSON
    $row['amenities'] = json_decode($row['amenities'] ?? "[]", true);
    $row['availability'] = json_decode($row['availability'] ?? "{}", true);
    $row['images'] = json_decode($row['images'] ?? "[]", true);

    // Rename brgy → barangay
    if (isset($row['brgy'])) $row['barangay'] = $row['brgy'];

    // Build full address
    $streetPart = trim(($row['house_no'] ?? '') . ' ' . ($row['street'] ?? ''));
    $floorPart  = trim($row['floor_unit'] ?? '');

    $addressParts = array_filter([
        $streetPart !== '' ? $streetPart : null,
        $floorPart !== '' ? $floorPart : null,
        $row['barangay'] ?? null,
        "Muntinlupa",
        $row['postal_code'] ?? null
    ]);

    $row['full_address'] = implode(", ", $addressParts);

    // Image URLs
    if (is_array($row['images'])) {
        foreach ($row['images'] as &$img) {
            if (strpos($img, 'http') !== 0) {
                $img = "http://localhost/THESIS_SYSTEM/phpBackend/" . $img;
            }
        }
    }

    echo json_encode($row);
}
 else {
    echo json_encode(["success" => false, "message" => "Listing not found"]);
}

$stmt->close();
$conn->close();
?>
