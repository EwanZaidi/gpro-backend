<?php

// Test contact form data for live server
$contactData = [
    "fullName" => "Ewan Zaidi",
    "email" => "ewanzaidi92@gmail.com",
    "phone" => "+60123456789",
    "subject" => "Test Contact Form - Live Server",
    "message" => "This is a test message from the live server.\n\nTesting the contact form functionality.\n\nBest regards,\nEwan",
    "inquiryType" => "General Inquiry",
    "companyName" => "Test Company",
    "companyWebsite" => "https://testcompany.com"
];

echo "Testing Contact Form on Live Server\n";
echo "==================================\n\n";
echo "Server: https://gprotechnologies.com/api_proxy.php\n\n";

echo "Contact Form Data:\n";
echo json_encode($contactData, JSON_PRETTY_PRINT) . "\n\n";

// Make the request to live server
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => 'https://gprotechnologies.com/api_proxy.php',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($contactData),
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json'
    ],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_FOLLOWLOCATION => true
]);

echo "Making request to live server...\n\n";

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
        echo "✅ SUCCESS: Contact form submitted successfully!\n";
        if (isset($responseData['message'])) {
            echo "Message: " . $responseData['message'] . "\n";
        }
    } else {
        echo "❌ FAILED: Contact form submission failed\n";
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
    echo "Response might be HTML or plain text\n";
}

