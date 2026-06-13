<?php
// File: D:\Scanner_Bridge\local_scanner.php

// 1. Open CORS so your main website on port 8000 can talk to this local server
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET");
header("Content-Type: application/json");

// 2. Route the request
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($uri === '/scan') {
    $temp_file = __DIR__ . '\temp_scan.jpg';

    // Clean up any old scans leftover from a previous session
    if (file_exists($temp_file)) {
        unlink($temp_file);
    }

    // 3. Define the NAPS2 Command-Line Execution
    // We explicitly tell it to use the "GateScanner" profile you created in Step 1
    $naps2_path = '"C:\Program Files\NAPS2\naps2.console.exe"';
    $command = $naps2_path . ' -p "GateScanner" -o "' . $temp_file . '" --force 2>&1';

    // 4. Trigger the hardware silently
    exec($command, $output, $return_var);

    // 5. Package the image and send it back to the browser
    if ($return_var === 0 && file_exists($temp_file)) {
        $image_data = file_get_contents($temp_file);
        $base64 = base64_encode($image_data);
        
        echo json_encode([
            "status" => "success",
            "image_data" => "data:image/jpeg;base64," . $base64
        ]);
    } else {
        // If the scanner is turned off or unplugged, send the error back gracefully
        $error_details = implode(" ", $output);
        echo json_encode([
            "status" => "error",
            "message" => "Hardware failed. Ensure scanner is on. Details: " . $error_details
        ]);
    }
} else {
    // A simple heartbeat check
    echo json_encode(["status" => "online", "message" => "PHP Scanner Bridge is Active!"]);
}
?>