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
        echo "=== Token Request Details ===\n";
        echo "Token URL: " . $this->tokenUrl . "\n";
        echo "Client ID: " . $this->clientId . "\n";
        echo "Scope: " . $this->scope . "\n";
        echo "===========================\n\n";
        
        // Fetch new token from API
        $ch = curl_init();
        
        $postFields = [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret
        ];
        
        // Add scope if configured
        if ($this->scope) {
            $postFields['scope'] = $this->scope;
        }
        
        echo "Request Body:\n";
        echo http_build_query($postFields) . "\n\n";
        
        curl_setopt_array($ch, [
            CURLOPT_URL => $this->tokenUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($postFields),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_TIMEOUT => 30,
            CURLOPT_VERBOSE => true
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        echo "=== Response Details ===\n";
        echo "HTTP Code: " . $httpCode . "\n";
        
        if ($error) {
            echo "cURL Error: " . $error . "\n";
            return null;
        }
        
        echo "Raw Response:\n" . $response . "\n\n";
        
        if ($httpCode !== 200) {
            echo "❌ Failed to get token. HTTP Code: " . $httpCode . "\n";
            return null;
        }
        
        $tokenData = json_decode($response, true);
        if (!isset($tokenData['access_token'])) {
            echo "❌ Invalid token response - no access_token found\n";
            return null;
        }
        
        echo "✅ Token obtained successfully!\n";
        echo "Token Type: " . ($tokenData['token_type'] ?? 'N/A') . "\n";
        echo "Expires In: " . ($tokenData['expires_in'] ?? 'N/A') . " seconds\n";
        echo "Token (first 50 chars): " . substr($tokenData['access_token'], 0, 50) . "...\n\n";
        
        return $tokenData['access_token'];
    }
}

// Test the token retrieval
echo "Testing Token Retrieval from IdentityServer4\n";
echo "==========================================\n\n";

try {
    $tokenManager = new APITokenManager();
    $token = $tokenManager->getToken();
    
    if ($token) {
        echo "🎉 SUCCESS: Token retrieved successfully!\n";
    } else {
        echo "❌ FAILED: Could not retrieve token\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
