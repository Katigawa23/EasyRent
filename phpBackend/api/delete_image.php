<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(200);
    exit;
}

include_once("../api/db.php");

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data["filename"]) || empty($data["filename"])) {
    echo json_encode(["success" => false, "message" => "Filename not provided."]);
    exit;
}

$filename = basename($data["filename"]);
$uploadsRoot = realpath("../uploads");

if (!$uploadsRoot) {
    echo json_encode(["success" => false, "message" => "Uploads directory not found."]);
    exit;
}

//Find the file in any user's folder
$foundPath = null;
foreach (glob($uploadsRoot . "/user_*/*") as $filePath) {
    if (basename($filePath) === $filename) {
        $foundPath = $filePath;
        break;
    }
}

if (!$foundPath || !file_exists($foundPath)) {
    echo json_encode(["success" => false, "message" => "File not found on server."]);
    exit;
}

try {
    $query = $conn->prepare("DELETE FROM images WHERE filename = ?");
    $query->execute([$filename]);
} catch (Exception $e) {

}

if (unlink($foundPath)) {
    echo json_encode(["success" => true, "message" => "Image deleted successfully."]);
} else {
    echo json_encode(["success" => false, "message" => "Failed to delete file from server."]);
}
?>
