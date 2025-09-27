<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    die('Anda harus login');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_FILES['test_file']) && $_FILES['test_file']['error'] == 0) {
        $uploadDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $fileName = 'test_' . time() . '_' . $_FILES['test_file']['name'];
        $uploadPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
        
        echo "<h3>Upload Information:</h3>";
        echo "<table class='table'>";
        echo "<tr><td>Original Name</td><td>" . $_FILES['test_file']['name'] . "</td></tr>";
        echo "<tr><td>Temp Name</td><td>" . $_FILES['test_file']['tmp_name'] . "</td></tr>";
        echo "<tr><td>Size</td><td>" . ($_FILES['test_file']['size'] / 1024 / 1024) . " MB</td></tr>";
        echo "<tr><td>Type</td><td>" . $_FILES['test_file']['type'] . "</td></tr>";
        echo "<tr><td>Error</td><td>" . $_FILES['test_file']['error'] . "</td></tr>";
        echo "</table>";
        
        echo "<h3>Upload Path:</h3>";
        echo "<p>" . $uploadPath . "</p>";
        
        if (move_uploaded_file($_FILES['test_file']['tmp_name'], $uploadPath)) {
            echo "<div class='alert alert-success'>File uploaded successfully!</div>";
            echo "<p>File exists: " . (file_exists($uploadPath) ? 'Yes' : 'No') . "</p>";
            echo "<p>File size: " . filesize($uploadPath) . " bytes</p>";
            echo "<a href='download.php?file=" . urlencode($fileName) . "' class='btn btn-primary'>Download File</a>";
        } else {
            echo "<div class='alert alert-danger'>Upload failed!</div>";
            echo "<p>Error: " . $_FILES['test_file']['error'] . "</p>";
        }
    } else {
        echo "<div class='alert alert-danger'>No file uploaded or error occurred</div>";
    }
}
?>