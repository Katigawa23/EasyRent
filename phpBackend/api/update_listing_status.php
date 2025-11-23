<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

include "db.php";

// Read JSON input
$data = json_decode(file_get_contents("php://input"));

if (!isset($data->id) || !isset($data->status)) {
    echo json_encode(["success" => false, "message" => "Missing fields"]);
    exit;
}

$id = $conn->real_escape_string($data->id);
$status = $conn->real_escape_string($data->status);

// Update the status
$sql = "UPDATE listings SET status='$status' WHERE id='$id'";

if ($conn->query($sql)) {
    echo json_encode(["success" => true, "message" => "Status updated"]);
} else {
    echo json_encode(["success" => false, "message" => "Database update failed"]);
}
?>
