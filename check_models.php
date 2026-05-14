<?php
// Check if the model files exist and return status as JSON

// Initialize status array
$response = ['modelsExist' => false, 'missingFiles' => []];

// Define the required model files
$requiredFiles = [
    'ssd_mobilenetv1_model-weights_manifest.json',
    'ssd_mobilenetv1_model-shard1',
    'ssd_mobilenetv1_model-shard2',
    'face_landmark_68_model-weights_manifest.json',
    'face_landmark_68_model-shard1',
    'face_recognition_model-weights_manifest.json',
    'face_recognition_model-shard1',
    'face_recognition_model-shard2'
];

// Check if all required files exist
$allFilesExist = true;
foreach ($requiredFiles as $file) {
    $filePath = 'models/' . $file;
    if (!file_exists($filePath)) {
        $allFilesExist = false;
        $response['missingFiles'][] = $file;
    }
}

$response['modelsExist'] = $allFilesExist;

// Return JSON response
header('Content-Type: application/json');
echo json_encode($response);
?>
