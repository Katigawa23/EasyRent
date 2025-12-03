<?php
header("Access-Control-Allow-Origin: http://localhost:3000");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

include 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
    
    if (!$user_id) {
        echo json_encode([
            "success" => false, 
            "message" => "User ID is required",
            "has_active_rental" => false
        ]);
        exit;
    }
    
    try {
        // Check for active rentals (upcoming or active status, lease hasn't ended)
        $stmt = $conn->prepare("
            SELECT COUNT(*) as active_count 
            FROM rentals 
            WHERE user_id = ? 
            AND status IN ('upcoming', 'active') 
            AND lease_end >= CURDATE()
        ");
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        
        $has_active_rental = $row['active_count'] > 0;
        
        // If user has active rental, get the details
        $active_rental = null;
        if ($has_active_rental) {
            $details_stmt = $conn->prepare("
                SELECT 
                    r.property_name,
                    r.lease_start,
                    r.lease_end,
                    r.status,
                    l.title as property_title
                FROM rentals r
                LEFT JOIN listings l ON r.listing_id = l.id
                WHERE r.user_id = ? 
                AND r.status IN ('upcoming', 'active') 
                AND r.lease_end >= CURDATE()
                ORDER BY r.lease_start ASC
                LIMIT 1
            ");
            
            $details_stmt->bind_param("i", $user_id);
            $details_stmt->execute();
            $details_result = $details_stmt->get_result();
            $active_rental = $details_result->fetch_assoc();
        }
        
        echo json_encode([
            "success" => true,
            "has_active_rental" => $has_active_rental,
            "active_rental" => $active_rental,
            "count" => $row['active_count']
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            "success" => false, 
            "message" => "Error: " . $e->getMessage(),
            "has_active_rental" => false
        ]);
    }
} else {
    echo json_encode([
        "success" => false, 
        "message" => "Invalid request method",
        "has_active_rental" => false
    ]);
}

$conn->close();
?>