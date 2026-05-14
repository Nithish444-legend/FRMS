<?php
// Initialize the session
session_start();
 
// Check if the user is logged in, if not then redirect to login page
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: login.php");
    exit;
}

// Define the model URLs
$models = [
    // SSD MobileNet Models
    "ssd_mobilenetv1_model-weights_manifest.json" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-weights_manifest.json",
    "ssd_mobilenetv1_model-shard1" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-shard1",
    "ssd_mobilenetv1_model-shard2" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/ssd_mobilenetv1_model-shard2",
    
    // Face Landmark Model
    "face_landmark_68_model-weights_manifest.json" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_landmark_68_model-weights_manifest.json",
    "face_landmark_68_model-shard1" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_landmark_68_model-shard1",
    
    // Face Recognition Model
    "face_recognition_model-weights_manifest.json" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-weights_manifest.json",
    "face_recognition_model-shard1" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-shard1",
    "face_recognition_model-shard2" => "https://github.com/justadudewhohacks/face-api.js/raw/master/weights/face_recognition_model-shard2"
];

// Create models directory if it doesn't exist
if (!file_exists("models")) {
    mkdir("models", 0777, true);
}

// Clean up existing model files to ensure fresh downloads
$files = glob('models/*');
foreach ($files as $file) {
    if (is_file($file)) {
        unlink($file);
    }
}

// Download each model file with error handling
$results = [];
foreach ($models as $filename => $url) {
    $targetPath = "models/" . $filename;
    
    // Create context to handle HTTPS requests
    $context = stream_context_create([
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
    
    // Try to download the file
    $fileContent = @file_get_contents($url, false, $context);
    if ($fileContent === false) {
        $results[$filename] = "Download failed: " . (error_get_last() ? error_get_last()['message'] : 'Unknown error');
    } else {
        // Save the file
        if (file_put_contents($targetPath, $fileContent) !== false) {
            $results[$filename] = "Downloaded successfully";
        } else {
            $results[$filename] = "Failed to save file";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Face Models</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-5">
        <h1 class="mb-4">Face-API.js Model Download Results</h1>
        
        <div class="alert alert-info">
            <p>These model files are required for face detection and recognition functionality.</p>
        </div>
        
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Model File</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $filename => $status): ?>
                <tr>
                    <td><?php echo htmlspecialchars($filename); ?></td>
                    <td>
                        <?php if (strpos($status, "Downloaded successfully") !== false): ?>
                            <span class="text-success"><?php echo htmlspecialchars($status); ?></span>
                        <?php elseif (strpos($status, "File already exists") !== false): ?>
                            <span class="text-info"><?php echo htmlspecialchars($status); ?></span>
                        <?php else: ?>
                            <span class="text-danger"><?php echo htmlspecialchars($status); ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="alert alert-success">
            <p><strong>Next steps:</strong></p>
            <ol>
                <li>Once all models are downloaded successfully, you can start using the face recognition features.</li>
                <li>If any downloads failed, you may need to check your internet connection and try again.</li>
                <li>Return to the <a href="index.php" class="alert-link">main page</a> to use the face recognition system.</li>
            </ol>
        </div>
    </div>
</body>
</html>
