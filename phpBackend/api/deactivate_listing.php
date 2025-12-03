<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST");
header("Content-Type: application/json");

include "db.php";

$data = json_decode(file_get_contents("php://input"), true);
$listing_id = isset($data['id']) ? (int)$data['id'] : 0;

if ($listing_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Invalid listing ID"
    ]);
    exit;
}

// First check if listing is rented
$check_sql = "SELECT 
    CASE 
        WHEN EXISTS (
            SELECT 1 FROM rentals r 
            WHERE r.listing_id = ? 
            AND r.status IN ('active', 'upcoming', 'current')
        ) THEN 'rented'
        WHEN EXISTS (
            SELECT 1 FROM booking b 
            WHERE b.listing_id = ? 
            AND b.status = 'approved'
        ) THEN 'rented'
        ELSE 'available'
    END as rental_status,
    is_active
    FROM listings WHERE id = ?";
    
$stmt = $conn->prepare($check_sql);
$stmt->bind_param("iii", $listing_id, $listing_id, $listing_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    echo json_encode([
        "success" => false,
        "message" => "Listing not found"
    ]);
    exit;
}

if ($row['rental_status'] === 'rented') {
    echo json_encode([
        "success" => false,
        "message" => "Cannot deactivate a rented property"
    ]);
    exit;
}

// Toggle is_active status (1 = active, 0 = deactivated)
$new_status = $row['is_active'] == 1 ? 0 : 1;
$action = $new_status == 1 ? 'activated' : 'deactivated';

$update_sql = "UPDATE listings SET is_active = ? WHERE id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("ii", $new_status, $listing_id);

if ($update_stmt->execute()) {
    echo json_encode([
        "success" => true,
        "message" => "Listing $action successfully",
        "is_active" => $new_status
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => "Failed to update listing"
    ]);
}

$update_stmt->close();
$stmt->close();
$conn->close();
?>