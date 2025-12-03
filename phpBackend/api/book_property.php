<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

// Handle preflight request
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required fields
    $required_fields = ['listing_id', 'user_id', 'name', 'age', 'gender', 'bday', 'contact', 'email', 'occupation', 'civilStatus', 'occupants', 'stayDuration', 'moveInDate'];
    
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            echo json_encode(["success" => false, "message" => "Missing required field: $field"]);
            exit;
        }
    }

    try {
        // Check for existing booking
        $check_stmt = $conn->prepare("SELECT id FROM booking WHERE user_id = ? AND listing_id = ? AND status IN ('pending', 'approved')");
        $check_stmt->bind_param("ii", $data['user_id'], $data['listing_id']);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows > 0) {
            echo json_encode(["success" => false, "message" => "You already have a booking for this property. Please wait for the landlord's response."]);
            exit;
        }

        // Get landlord_id from the listing
        $listing_id = $data['listing_id'];
        $stmt = $conn->prepare("SELECT user_id FROM listings WHERE id = ?");
        $stmt->bind_param("i", $listing_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(["success" => false, "message" => "Listing not found"]);
            exit;
        }
        
        $listing = $result->fetch_assoc();
        $landlord_id = $listing['user_id'];
        
        // Insert booking
        $stmt = $conn->prepare("
            INSERT INTO booking (
                listing_id, landlord_id, user_id, name, age, gender, bday, 
                contact, email, occupation, civilStatus, occupants, 
                stayDuration, moveInDate, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        
        $stmt->bind_param(
            "iiisisssssiiss", 
            $data['listing_id'],
            $landlord_id,
            $data['user_id'],
            $data['name'],
            $data['age'],
            $data['gender'],
            $data['bday'],
            $data['contact'],
            $data['email'],
            $data['occupation'],
            $data['civilStatus'],
            $data['occupants'],
            $data['stayDuration'],
            $data['moveInDate']
        );
        
        if ($stmt->execute()) {
            echo json_encode(["success" => true, "message" => "Booking submitted successfully"]);
        } else {
            echo json_encode(["success" => false, "message" => "Failed to submit booking: " . $stmt->error]);
        }
        
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>