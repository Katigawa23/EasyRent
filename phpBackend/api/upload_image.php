<?php
// ===== CORS HEADERS =====
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json; charset=UTF-8");

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Initialize response
$response = ['success' => false, 'paths' => [], 'errors' => []];

// ===== Get User ID =====
// Expecting the React frontend to send it in FormData (e.g. formData.append("user_id", userId))
$user_id = isset($_POST['user_id']) ? $_POST['user_id'] : null;

if (!$user_id) {
    echo json_encode(["success" => false, "message" => "User ID is required."]);
    exit;
}

// ===== Create user-specific folder =====
$uploadDir = __DIR__ . '/../uploads/user_' . $user_id . '/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// ===== Handle File Uploads =====
if (isset($_FILES['images'])) {
    foreach ($_FILES['images']['tmp_name'] as $key => $tmpName) {
        $fileName = basename($_FILES['images']['name'][$key]);

        // To avoid overwriting, add timestamp or random suffix
        $uniqueName = time() . "_" . uniqid() . "_" . $fileName;
        $targetPath = $uploadDir . $uniqueName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            // Return relative URL path (for React)
            $response['paths'][] = 'uploads/user_' . $user_id . '/' . $uniqueName;
        } else {
            $response['errors'][] = "Failed to upload {$fileName}";
        }
    }

    // Mark as successful if all images uploaded
    if (count($response['paths']) > 0 && count($response['errors']) === 0) {
        $response['success'] = true;
        $response['message'] = "Images uploaded successfully!";
    }
} else {
    $response['errors'][] = "No images received.";
}

echo json_encode($response);
?>
