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

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    
    $booking_id = $data['booking_id'] ?? null;
    $status = $data['status'] ?? null;
    
    if (!$booking_id || !$status) {
        echo json_encode(["success" => false, "message" => "Booking ID and status are required"]);
        exit;
    }
    
    try {
        // Start transaction
        $conn->begin_transaction();
        
        // First, get booking details before updating
        $get_booking_stmt = $conn->prepare("
            SELECT b.*, l.title as property_name, l.price as monthly_rent, l.user_id as listing_owner_id 
            FROM booking b 
            JOIN listings l ON b.listing_id = l.id 
            WHERE b.id = ?
        ");
        $get_booking_stmt->bind_param("i", $booking_id);
        $get_booking_stmt->execute();
        $booking_result = $get_booking_stmt->get_result();
        
        if ($booking_result->num_rows === 0) {
            throw new Exception("Booking not found");
        }
        
        $booking = $booking_result->fetch_assoc();
        $listing_id = $booking['listing_id'];
        $user_id = $booking['user_id'];
        $landlord_id = $booking['landlord_id'];
        
        // Update booking status
        $stmt = $conn->prepare("UPDATE booking SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $booking_id);
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update booking status");
        }
        
        // Handle different statuses
        if ($status === 'approved') {
            // Mark property as 'rented' in listings table
            $update_property_stmt = $conn->prepare("UPDATE listings SET status = 'rented' WHERE id = ?");
            $update_property_stmt->bind_param("i", $listing_id);
            
            if (!$update_property_stmt->execute()) {
                throw new Exception("Failed to update property status to rented");
            }
            
            // Check if rental already exists for this booking
            $check_stmt = $conn->prepare("SELECT id FROM rentals WHERE booking_id = ?");
            $check_stmt->bind_param("i", $booking_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows === 0) {
                // Create rental record
                $rental_stmt = $conn->prepare("
                    INSERT INTO rentals (
                        booking_id, 
                        user_id, 
                        landlord_id, 
                        listing_id, 
                        property_name, 
                        monthly_rent, 
                        lease_start, 
                        lease_end, 
                        occupants, 
                        status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
                ");
                
                // Calculate lease end date based on stay duration
                $lease_start = $booking['moveInDate'];
                $stay_duration = $booking['stayDuration'];
                
                // Parse stay duration (e.g., "6 months", "1 year")
                $duration_parts = explode(' ', $stay_duration);
                $duration_value = intval($duration_parts[0]);
                $duration_unit = isset($duration_parts[1]) ? strtolower($duration_parts[1]) : 'months';
                
                if (strpos($duration_unit, 'year') !== false) {
                    $months_to_add = $duration_value * 12;
                } else {
                    $months_to_add = $duration_value;
                }
                
                $lease_end = date('Y-m-d', strtotime($lease_start . " + $months_to_add months"));
                
                $rental_stmt->bind_param(
                    "iiiissssi",
                    $booking_id,
                    $user_id,
                    $landlord_id,
                    $listing_id,
                    $booking['property_name'],
                    $booking['monthly_rent'],
                    $lease_start,
                    $lease_end,
                    $booking['occupants']
                );
                
                if (!$rental_stmt->execute()) {
                    throw new Exception("Failed to create rental record: " . $conn->error);
                }
                
                // Create notification for tenant
                $notification_msg = "Your booking for " . $booking['property_name'] . " has been approved!";
                $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'success')");
                $notif_stmt->bind_param("is", $user_id, $notification_msg);
                $notif_stmt->execute();
            }
            
        } elseif ($status === 'rejected') {
            // Check if there are any other approved bookings for this property
            $check_approved_stmt = $conn->prepare("
                SELECT COUNT(*) as approved_count 
                FROM booking 
                WHERE listing_id = ? 
                AND status = 'approved'
                AND id != ?
            ");
            $check_approved_stmt->bind_param("ii", $listing_id, $booking_id);
            $check_approved_stmt->execute();
            $approved_result = $check_approved_stmt->get_result();
            $approved_data = $approved_result->fetch_assoc();
            
            // If no other approved bookings, set property back to 'active'
            if ($approved_data['approved_count'] == 0) {
                $update_property_stmt = $conn->prepare("UPDATE listings SET status = 'active' WHERE id = ?");
                $update_property_stmt->bind_param("i", $listing_id);
                
                if (!$update_property_stmt->execute()) {
                    throw new Exception("Failed to update property status to active");
                }
            }
            
            // Delete any rental record associated with this booking
            $delete_rental_stmt = $conn->prepare("DELETE FROM rentals WHERE booking_id = ?");
            $delete_rental_stmt->bind_param("i", $booking_id);
            $delete_rental_stmt->execute();
            
            // Create notification for tenant
            $notification_msg = "Your booking for " . $booking['property_name'] . " has been rejected by the landlord.";
            $notif_stmt = $conn->prepare("INSERT INTO notifications (user_id, message, type) VALUES (?, ?, 'info')");
            $notif_stmt->bind_param("is", $user_id, $notification_msg);
            $notif_stmt->execute();
            
        } elseif ($status === 'cancelled') {
            // Handle cancelled status (for rentals)
            $update_rental_stmt = $conn->prepare("UPDATE rentals SET status = 'cancelled' WHERE booking_id = ?");
            $update_rental_stmt->bind_param("i", $booking_id);
            $update_rental_stmt->execute();
            
            // Update listing status back to 'active'
            $update_property_stmt = $conn->prepare("UPDATE listings SET status = 'active' WHERE id = ?");
            $update_property_stmt->bind_param("i", $listing_id);
            $update_property_stmt->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
        echo json_encode([
            "success" => true, 
            "message" => "Booking status updated to $status successfully",
            "booking_id" => $booking_id
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        echo json_encode([
            "success" => false, 
            "message" => "Error: " . $e->getMessage()
        ]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid request method"]);
}

$conn->close();
?>