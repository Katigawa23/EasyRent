<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    $listing_id = isset($_GET['listing_id']) ? intval($_GET['listing_id']) : 0;
    
    if (!$user_id || !$listing_id) {
        echo json_encode(["success" => false, "message" => "User ID and Listing ID are required"]);
        exit;
    }
    
    try {
        // Check if user already has a booking for this listing
        $stmt = $conn->prepare("
            SELECT status 
            FROM booking 
            WHERE user_id = ? AND listing_id = ? 
            AND status IN ('pending', 'approved')
            LIMIT 1
        ");
        
        $stmt->bind_param("ii", $user_id, $listing_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $booking = $result->fetch_assoc();
            echo json_encode([
                "success" => true, 
                "has_booking" => true,
                "booking_status" => $booking['status'],
                "message" => "User already has a booking for this property"
            ]);
        } else {
            echo json_encode([
                "success" => true, 
                "has_booking" => false,
                "message" => "No existing booking found"
            ]);
        }
        
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>