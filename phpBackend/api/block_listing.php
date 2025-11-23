<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

include "db.php";

$data = json_decode(file_get_contents("php://input"));

if (!isset($data->id)) {
    echo json_encode(["success" => false, "message" => "Missing listing ID"]);
    exit;
}

$id = $conn->real_escape_string($data->id);

// Block listing
$sql = "UPDATE listings SET status='blocked' WHERE id='$id'";

if ($conn->query($sql)) {
    echo json_encode(["success" => true, "message" => "Listing has been blocked"]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to block listing"]);
}
?>
