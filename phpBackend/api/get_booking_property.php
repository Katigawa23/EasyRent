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
    // Get user_id from query parameter (this is the logged-in user's ID)
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if (!$user_id) {
        echo json_encode(["success" => false, "message" => "User ID is required"]);
        exit;
    }
    
    try {
        // First, check if this user is a landlord and get their landlord_id
        $stmt = $conn->prepare("SELECT landlord_id FROM landlordreg WHERE user_id = ? AND status = 'approved'");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            echo json_encode(["success" => false, "message" => "User is not an approved landlord"]);
            exit;
        }
        
        $landlord = $result->fetch_assoc();
        $landlord_id = $landlord['landlord_id'];
        
        // Now get bookings for this landlord with property details including images
        $stmt = $conn->prepare("
            SELECT 
                b.*,
                l.title as property_title,
                l.type as property_type,
                l.price as property_price,
                l.brgy as property_barangay,
                l.street as property_street,
                l.house_no as property_house_no,
                l.images as property_images,  -- Add this line to get images
                u.first_name as tenant_first_name,
                u.last_name as tenant_last_name,
                u.email as tenant_email,
                u.contact as tenant_contact
            FROM booking b
            JOIN listings l ON b.listing_id = l.id
            JOIN users u ON b.user_id = u.id
            WHERE b.landlord_id = ?
            ORDER BY b.created_at DESC
        ");
        
        $stmt->bind_param("i", $landlord_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            // Format the address
            $address_parts = array_filter([
                $row['property_house_no'],
                $row['property_street'],
                $row['property_barangay']
            ]);
            $property_address = implode(', ', $address_parts);
            
            // Parse images JSON
            $property_images = [];
            if (!empty($row['property_images'])) {
                $images_data = json_decode($row['property_images'], true);
                if (is_array($images_data)) {
                    $property_images = $images_data;
                }
            }
            
            $bookings[] = [
                'id' => $row['id'],
                'listing_id' => $row['listing_id'],
                'tenant_name' => $row['name'],
                'tenant_age' => $row['age'],
                'tenant_gender' => $row['gender'],
                'tenant_birthday' => $row['bday'],
                'tenant_contact' => $row['contact'],
                'tenant_email' => $row['email'],
                'tenant_occupation' => $row['occupation'],
                'tenant_civil_status' => $row['civilStatus'],
                'occupants' => $row['occupants'],
                'stay_duration' => $row['stayDuration'],
                'move_in_date' => $row['moveInDate'],
                'status' => $row['status'],
                'created_at' => $row['created_at'],
                'property_title' => $row['property_title'],
                'property_type' => $row['property_type'],
                'property_price' => $row['property_price'],
                'property_address' => $property_address ?: 'Address not specified',
                'property_images' => $property_images  // Add images to response
            ];
        }
        
        echo json_encode(["success" => true, "bookings" => $bookings]);
        
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>