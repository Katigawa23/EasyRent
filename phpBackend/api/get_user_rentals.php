<?php
// get_user_rentals.php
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
        // Get rentals from rentals table
        $stmt = $conn->prepare("
            SELECT 
                r.*,
                l.title as property_name,
                l.type as property_type,
                l.price as monthly_rent,
                l.brgy as barangay,
                l.street,
                l.house_no,
                l.floor_unit,
                l.postal_code,
                l.status as listing_status,
                u.first_name as landlord_first_name,
                u.last_name as landlord_last_name,
                u.contact as landlord_contact,
                u.email as landlord_email
            FROM rentals r
            JOIN listings l ON r.listing_id = l.id
            JOIN users u ON r.landlord_id = u.id
            WHERE r.user_id = ?
            ORDER BY r.lease_start DESC
        ");
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $rentals = [];
        while ($row = $result->fetch_assoc()) {
            // Format the address
            $address_parts = array_filter([
                $row['house_no'] ? '#' . $row['house_no'] : '',
                $row['street'],
                $row['barangay']
            ]);
            $property_address = implode(', ', $address_parts);
            
            $rentals[] = [
                'id' => $row['id'],
                'booking_id' => $row['booking_id'],
                'listing_id' => $row['listing_id'],
                'property_name' => $row['property_name'],
                'property_type' => $row['property_type'],
                'property_address' => $property_address ?: 'Address not specified',
                'monthly_rent' => $row['monthly_rent'],
                'landlord_id' => $row['landlord_id'],
                'landlord_name' => $row['landlord_first_name'] . ' ' . $row['landlord_last_name'],
                'landlord_contact' => $row['landlord_contact'],
                'landlord_email' => $row['landlord_email'],
                'lease_start' => $row['lease_start'],
                'lease_end' => $row['lease_end'],
                'occupants' => $row['occupants'],
                'status' => $row['status'],
                'listing_status' => $row['listing_status'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }
        
        echo json_encode([
            "success" => true, 
            "rentals" => $rentals,
            "count" => count($rentals)
        ]);
        
    } catch (Exception $e) {
        echo json_encode(["success" => false, "message" => "Error: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>