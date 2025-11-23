<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
include "db.php";

$sql = "
    SELECT 
        listings.*, 
        landlordreg.first_name, 
        landlordreg.middle_name, 
        landlordreg.last_name,
        CONCAT(landlordreg.first_name, ' ', landlordreg.last_name) AS landlord_name
    FROM listings
    LEFT JOIN landlordreg 
        ON listings.user_id = landlordreg.user_id
    ORDER BY listings.id DESC
";

$result = $conn->query($sql);

$listings = [];

while ($row = $result->fetch_assoc()) {

    // JSON DECODE
    $row['amenities'] = json_decode($row['amenities'], true);
    $row['availability'] = json_decode($row['availability'], true);
    $row['images'] = json_decode($row['images'], true);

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
    $locationParts = [];
   // LOCATION COMBINE
$row['brgy'] = $row['brgy'] ?? "";
$locationParts = [];
$locationParts[] = $row['brgy'];
$row['location'] = implode(", ", $locationParts);


    // DATE FORMAT
// DATE FORMAT
$dateField = $row['created_at'] ?? null;

if (!empty($dateField)) {
    $row['date_posted_formatted'] = date("M d, Y", strtotime($dateField));
} else {
    $row['date_posted_formatted'] = "N/A";
}



    $listings[] = $row;
}

echo json_encode([
    "success" => true,
    "listings" => $listings
]);
?>
