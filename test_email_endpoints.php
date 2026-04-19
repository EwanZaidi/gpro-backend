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

class APITokenManager {
    private $tokenUrl;
    private $clientId;
    private $clientSecret;
    private $scope;
    private $tokenCacheFile;
    
    public function __construct() {
        $this->tokenUrl = getenv('TOKEN_API_URL');
        $this->clientId = getenv('API_CLIENT_ID');
        $this->clientSecret = getenv('API_CLIENT_SECRET');
        $this->scope = getenv('API_SCOPE');
        $this->tokenCacheFile = __DIR__ . '/token_cache.json';
    }
    
    public function getToken() {
        // Fetch new token from API
        $ch = curl_init();
        
        $postFields = [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret
        ];
        
        if ($this->scope) {
            $postFields['scope'] = $this->scope;
        }
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->tokenUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postFields),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_TIMEOUT => 30
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode !== 200) {
            throw new Exception("Failed to get token. HTTP Code: " . $httpCode);
        }
        
        $tokenData = json_decode($response, true);
        if (!isset($tokenData['access_token'])) {
            throw new Exception("Invalid token response");
        }
        
        return $tokenData['access_token'];
    }
}

function testEndpoint($baseUrl, $endpoint, $token, $method = 'GET', $data = null) {
    $ch = curl_init();
    $url = $baseUrl . $endpoint;
    
    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json'
    ];
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 30
    ]);
    
    if ($data && in_array($method, ['POST', 'PUT', 'PATCH'])) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'status' => $httpCode,
        'data' => json_decode($response, true),
        'raw_response' => $response
    ];
}

echo "Testing Email API Endpoints\n";
echo "==========================\n\n";

try {
    $tokenManager = new APITokenManager();
    $token = $tokenManager->getToken();
    echo "✅ Token obtained successfully\n\n";
    
    $emailApiBaseUrl = getenv('EMAIL_API_BASE_URL');
    echo "Email API Base URL: " . $emailApiBaseUrl . "\n\n";
    
    // Test different endpoints
    $endpoints = [
        '/v1/sendemail',
        '/api/email/send',
        '/email/send',
        '/sendemail',
        '/api/v1/email/send',
        '/v1/email/send'
    ];
    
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
    
    foreach ($endpoints as $endpoint) {
        echo "Testing endpoint: " . $endpoint . "\n";
        echo "Full URL: " . $emailApiBaseUrl . $endpoint . "\n";
        
        $result = testEndpoint($emailApiBaseUrl, $endpoint, $token, 'POST', $emailData);
        
        echo "Status: " . $result['status'] . "\n";
        if ($result['status'] === 200 || $result['status'] === 201) {
            echo "✅ SUCCESS!\n";
            echo "Response: " . $result['raw_response'] . "\n";
            break;
        } else {
            echo "❌ Failed\n";
            echo "Response: " . $result['raw_response'] . "\n";
        }
        echo "---\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
