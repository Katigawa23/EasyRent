<?php
// get_all_listings.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include "db.php";

// Get query parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'available';
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$admin_mode = isset($_GET['admin']) ? (bool)$_GET['admin'] : false;

// For AdminListing - show ALL listings
if ($admin_mode) {
    $sql = "
        SELECT 
            listings.*, 
            landlordreg.first_name, 
            landlordreg.middle_name, 
            landlordreg.last_name,
            CONCAT(landlordreg.first_name, ' ', landlordreg.last_name) AS landlord_name,
            CASE 
                WHEN EXISTS (
                    SELECT 1 FROM rentals r 
                    WHERE r.listing_id = listings.id 
                    AND r.status IN ('active', 'upcoming', 'current')
                ) THEN 'rented'
                WHEN EXISTS (
                    SELECT 1 FROM booking b 
                    WHERE b.listing_id = listings.id 
                    AND b.status = 'approved'
                ) THEN 'rented'
                WHEN listings.status = 'rented' THEN 'rented'
                ELSE 'available'
            END as rental_status
        FROM listings
        LEFT JOIN landlordreg 
            ON listings.user_id = landlordreg.user_id
        ORDER BY listings.id DESC
    ";
    
    $result = $conn->query($sql);
}
// For MyListingPage - show user's listings with rental status
elseif ($user_id > 0) {
    $sql = "
        SELECT 
            listings.*, 
            landlordreg.first_name, 
            landlordreg.middle_name, 
            landlordreg.last_name,
            CONCAT(landlordreg.first_name, ' ', landlordreg.last_name) AS landlord_name,
            CASE 
                WHEN EXISTS (
                    SELECT 1 FROM rentals r 
                    WHERE r.listing_id = listings.id 
                    AND r.status IN ('active', 'upcoming', 'current')
                ) THEN 'rented'
                WHEN EXISTS (
                    SELECT 1 FROM booking b 
                    WHERE b.listing_id = listings.id 
                    AND b.status = 'approved'
                ) THEN 'rented'
                WHEN listings.status = 'rented' THEN 'rented'
                ELSE 'available'
            END as rental_status
        FROM listings
        LEFT JOIN landlordreg 
            ON listings.user_id = landlordreg.user_id
        WHERE listings.user_id = ?
        ORDER BY listings.id DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
}
// For AllListingsPage - show only available AND active properties
else {
    // Debug: First check what's in the database
    error_log("AllListingsPage API called - checking database");
    
    $sql = "
        SELECT 
            listings.*, 
            landlordreg.first_name, 
            landlordreg.middle_name, 
            landlordreg.last_name,
            CONCAT(landlordreg.first_name, ' ', landlordreg.last_name) AS landlord_name,
            CASE 
                WHEN EXISTS (
                    SELECT 1 FROM rentals r 
                    WHERE r.listing_id = listings.id 
                    AND r.status IN ('active', 'upcoming', 'current')
                ) THEN 'rented'
                WHEN EXISTS (
                    SELECT 1 FROM booking b 
                    WHERE b.listing_id = listings.id 
                    AND b.status = 'approved'
                ) THEN 'rented'
                ELSE 'available'
            END as rental_status
        FROM listings
        LEFT JOIN landlordreg 
            ON listings.user_id = landlordreg.user_id
        WHERE listings.is_active = 1
        ORDER BY listings.id DESC
    ";
    
    error_log("SQL Query for AllListingsPage: " . $sql);
    $result = $conn->query($sql);
}

$listings = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Debug: Log raw row
        error_log("Raw row from DB - ID: " . $row['id'] . ", Title: " . $row['title'] . ", Status: " . $row['status'] . ", is_active: " . $row['is_active']);
        
        // JSON DECODE
        $row['amenities'] = json_decode($row['amenities'], true);
        $row['availability'] = json_decode($row['availability'], true);
        $row['images'] = json_decode($row['images'], true);

        // Add rental status to the response
        $row['rental_status'] = $row['rental_status'] ?? 'available';

        // FIX IMAGE PATH
        if (is_array($row['images']) && count($row['images']) > 0) {
            foreach ($row['images'] as &$img) {
                if (strpos($img, 'http') !== 0) {
                    $img = "http://localhost/THESIS_SYSTEM/phpBackend/" . $img;
                }
            }
            $row['thumbnail'] = $row['images'][0];
        } else {
            $row['thumbnail'] = "http://localhost/THESIS_SYSTEM/phpBackend/default.jpg";
        }

        // LOCATION COMBINE
        $row['brgy'] = $row['brgy'] ?? "";
        $locationParts = [];
        $locationParts[] = $row['brgy'];
        $row['location'] = implode(", ", $locationParts);

        // DATE FORMAT
        $dateField = $row['created_at'] ?? null;
        if (!empty($dateField)) {
            $row['date_posted_formatted'] = date("M d, Y", strtotime($dateField));
        } else {
            $row['date_posted_formatted'] = "N/A";
        }

        $listings[] = $row;
    }
} else {
    error_log("Query failed: " . $conn->error);
}

// Clean up prepared statement if used
if ($user_id > 0 && isset($stmt)) {
    $stmt->close();
}

// Debug: Log final results
error_log("Total listings to return: " . count($listings));
foreach ($listings as $listing) {
    error_log("Listing ID " . $listing['id'] . " - rental_status: " . $listing['rental_status']);
}

echo json_encode([
    "success" => true,
    "listings" => $listings,
    "count" => count($listings),
    "available_count" => count(array_filter($listings, function($listing) {
        return $listing['rental_status'] === 'available';
    })),
    "rented_count" => count(array_filter($listings, function($listing) {
        return $listing['rental_status'] === 'rented';
    })),
    "admin_mode" => $admin_mode
]);

$conn->close();
?>