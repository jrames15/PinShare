<?php
session_start();
require_once 'config/database.php';

if (!isset($_GET['pin_id']) || !isset($_SESSION['user_id'])) {
    die('Invalid request');
}

$pin_id = (int)$_GET['pin_id'];
$query = "SELECT id, title, image_url FROM pins WHERE id = $pin_id";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) === 0) {
    die('Pin not found');
}

$pin = mysqli_fetch_assoc($result);
$image_url = $pin['image_url'];
$title = $pin['title'];

// Sanitize filename
$filename = preg_replace('/[^a-z0-9]/i', '_', $title) . '.jpg';

// Check if it's a local file or external URL
if (strpos($image_url, 'http') === 0) {
    // External URL - download from source
    $image_data = @file_get_contents($image_url);
    
    if ($image_data === false) {
        die('Could not download image');
    }
} else {
    // Local file
    $local_path = 'uploads/pins/' . $image_url;
    
    if (!file_exists($local_path)) {
        die('File not found');
    }
    
    $image_data = file_get_contents($local_path);
}

// Send download headers
header('Content-Type: image/jpeg');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($image_data));
header('Cache-Control: public, must-revalidate');
header('Pragma: public');

echo $image_data;
exit;
?>
