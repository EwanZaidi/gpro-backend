<?php

// Load environment variables
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        putenv(trim($line));
    }
}
loadEnv(__DIR__ . '/.env');

function testEndpoint($baseUrl, $endpoint, $method = 'GET') {
    $ch = curl_init();
    $url = $baseUrl . $endpoint;
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => true
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $httpCode,
        'response' => $response
    ];
}

echo "API Discovery Test\n";
echo "=================\n\n";

$baseUrl = getenv('EMAIL_API_BASE_URL');
echo "Base URL: " . $baseUrl . "\n\n";

// Test common API endpoints
$endpoints = [
    '/',
    '/api',
    '/api/v1',
    '/v1',
    '/health',
    '/status',
    '/swagger',
    '/swagger/v1/swagger.json',
    '/api-docs',
    '/docs',
    '/email',
    '/mail',
    '/send',
    '/test'
];

foreach ($endpoints as $endpoint) {
    echo "Testing: " . $endpoint . "\n";
    $result = testEndpoint($baseUrl, $endpoint);
    echo "Status: " . $result['status'] . "\n";
    
    if ($result['status'] === 200) {
        echo "✅ Found working endpoint!\n";
        echo "Response: " . substr($result['response'], 0, 200) . "...\n";
    } elseif ($result['status'] === 404) {
        echo "❌ Not found\n";
    } else {
        echo "⚠️  Status: " . $result['status'] . "\n";
        echo "Response: " . substr($result['response'], 0, 100) . "...\n";
    }
    echo "---\n";
}
