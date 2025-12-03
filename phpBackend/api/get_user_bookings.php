<?php
// get_user_bookings.php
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
    
    if (!$user_id) {
        echo json_encode(["success" => false, "message" => "User ID is required"]);
        exit;
    }
    
    try {
        // Get ONLY pending bookings for this user
        $stmt = $conn->prepare("
            SELECT 
                b.*,
                l.title as property_name,
                l.type as property_type,
                l.price as monthly_rent,
                l.brgy as property_barangay,
                l.street as property_street,
                l.house_no as property_house_no,
                u.first_name as landlord_first_name,
                u.last_name as landlord_last_name,
                u.contact as landlord_contact,
                u.email as landlord_email
            FROM booking b
            JOIN listings l ON b.listing_id = l.id
            LEFT JOIN users u ON b.landlord_id = u.id
            WHERE b.user_id = ? AND b.status = 'pending'
            ORDER BY b.created_at DESC
        ");
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $bookings = [];
        while ($row = $result->fetch_assoc()) {
            $address_parts = array_filter([
                $row['property_house_no'] ? '#' . $row['property_house_no'] : '',
                $row['property_street'],
                $row['property_barangay']
            ]);
            $property_address = implode(', ', $address_parts);
            
            $bookings[] = [
                'id' => $row['id'],
                'listing_id' => $row['listing_id'],
                'landlord_id' => $row['landlord_id'],
                'status' => $row['status'],
                'property_name' => $row['property_name'],
                'property_type' => $row['property_type'],
                'property_address' => $property_address ?: 'Address not specified',
                'monthly_rent' => $row['monthly_rent'],
                'landlord_name' => $row['landlord_first_name'] . ' ' . $row['landlord_last_name'],
                'landlord_contact' => $row['landlord_contact'],
                'landlord_email' => $row['landlord_email'],
                'move_in_date' => $row['moveInDate'],
                'stay_duration' => $row['stayDuration'],
                'occupants' => $row['occupants'],
                'created_at' => $row['created_at']
            ];
        }
        
        echo json_encode([
            "success" => true, 
            "bookings" => $bookings,
            "count" => count($bookings)
        ]);
        
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>