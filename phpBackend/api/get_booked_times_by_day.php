<?php 
header("Content-Type: application/json");
include("db.php");

$property_id = intval($_GET['property_id'] ?? 0);
$day = $_GET['day'] ?? '';
$date = $_GET['date'] ?? ''; // added date filter

if (!$property_id || !$day || !$date) {
    echo json_encode(["booked" => []]);
    exit;
}

// Get all booked times for the property on this day AND date (pending or accepted)
$sql = "SELECT DISTINCT time FROM viewings WHERE property_id=? AND day=? AND date=? AND status IN ('pending','accepted')";
$stmt = $conn->prepare($sql);
$stmt->bind_param("iss", $property_id, $day, $date);
$stmt->execute();
$result = $stmt->get_result();

$booked = [];
while ($row = $result->fetch_assoc()) {
    // Ensure time format matches React's HH:MM-HH:MM
    $booked[] = trim($row['time']);
}

echo json_encode(["booked" => $booked]);
?>
