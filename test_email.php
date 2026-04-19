<?php

// Test email data
$emailData = [
    "fromAddress" => "ewanzaidi92@gmail.com",
    "fromName" => "Ewan",
    "subject" => "Test web",
    "htmlContent" => "Test",
    "toEmails" => [
        "m.ridhwan@gprotechnologies.com",
        "amirin.s@gprotechnologies.com"
    ],
    "ccEmails" => [],
    "bccEmails" => []
];

echo "Testing Email Sending via API Proxy\n";
echo "==================================\n\n";

echo "Email Data:\n";
echo json_encode($emailData, JSON_PRETTY_PRINT) . "\n\n";

// Make the request to api_proxy.php
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8000/api_proxy.php',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($emailData),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json'
    ],
    CURLOPT_TIMEOUT => 30
]);

echo "Making request to api_proxy.php...\n\n";

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "=== Response Details ===\n";
echo "HTTP Code: " . $httpCode . "\n";

if ($error) {
    echo "cURL Error: " . $error . "\n";
    exit(1);
}

echo "Raw Response:\n" . $response . "\n\n";

// Parse and display the response
$responseData = json_decode($response, true);

if ($responseData) {
    if (isset($responseData['success']) && $responseData['success']) {
        echo "✅ SUCCESS: Email sent successfully!\n";
        if (isset($responseData['message'])) {
            echo "Message: " . $responseData['message'] . "\n";
        }
    } else {
        echo "❌ FAILED: Email sending failed\n";
        if (isset($responseData['error'])) {
            echo "Error: " . $responseData['error'] . "\n";
        }
        if (isset($responseData['status'])) {
            echo "Status: " . $responseData['status'] . "\n";
        }
    }
    
    if (isset($responseData['data'])) {
        echo "API Response Data:\n";
        echo json_encode($responseData['data'], JSON_PRETTY_PRINT) . "\n";
    }
} else {
    echo "❌ ERROR: Invalid JSON response\n";
}
