<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Content-Type: application/json");

include_once("db.php");

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id'])) {
    echo json_encode(["success" => false, "message" => "Missing listing ID."]);
    exit;
}

$id = intval($data['id']);

try {
    // Get image file paths before deleting listing
    $imageQuery = $conn->prepare("SELECT images FROM listings WHERE id = ?");
    $imageQuery->bind_param("i", $id);
    $imageQuery->execute();
    $result = $imageQuery->get_result();
    $imageData = $result->fetch_assoc();
    $imageQuery->close();

    //Delete the listing from DB
    $stmt = $conn->prepare("DELETE FROM listings WHERE id = ?");
    $stmt->bind_param("i", $id);

    if (!$stmt->execute()) {
        echo json_encode(["success" => false, "message" => "Failed to delete listing."]);
        exit;
    }

    $stmt->close();

    // Delete image files from uploads folder
if (!empty($imageData['images'])) {
    $images = json_decode($imageData['images'], true);

    if (is_array($images)) {
        foreach ($images as $imgUrl) {
            // Convert full URL to relative path
            $relativePath = str_replace("http://localhost/THESIS_SYSTEM/phpBackend/uploads/", "", $imgUrl);

            // ✅ FIX: add the missing slash between uploads/ and filename
            $filePath = __DIR__ . "/../uploads/" . $relativePath;

            // 🔍 Debug log — will help verify if the path is correct
            error_log("Trying to delete: " . $filePath);

            if (file_exists($filePath)) {
                unlink($filePath);
                error_log("Deleted: " . $filePath);
            } else {
                error_log("File not found: " . $filePath);
            }
        }
    }
}


    $conn->close();

    echo json_encode(["success" => true, "message" => "Listing and associated images deleted successfully."]);

} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>
