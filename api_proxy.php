<?php

// CORS headers
$allowed_origins = [
    "https://gprotechnologies.com",
    "https://staging.gprotechnologies.com"
];

if (isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
    header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
}

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Load .env
function loadEnv($path) {
    if (!file_exists($path)) {
        echo "ENV file not found: $path\n";
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;

        // split key=value
        list($name, $value) = array_map('trim', explode('=', $line, 2));

        // buang quote kalau ada
        $value = trim($value, "\"'");

        putenv("$name=$value");
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;

        
    }
}

loadEnv(__DIR__ . '/../.env');


echo "EMAIL_API_BASE_URL: " . getenv('EMAIL_API_BASE_URL') . "\n";
echo "FROM_EMAIL: " . getenv('FROM_EMAIL') . "\n";
echo "TO_EMAIL: " . getenv('TO_EMAIL') . "\n";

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
    
    private function getCachedToken() {
        if (!file_exists($this->tokenCacheFile)) {
            return null;
        }
        
        $cache = json_decode(file_get_contents($this->tokenCacheFile), true);
        if (!$cache || !isset($cache['expires_at']) || time() >= $cache['expires_at']) {
            return null;
        }
        
        return $cache['token'];
    }
    
    private function saveTokenToCache($token, $expiresIn) {
        $cache = [
            'token' => $token,
            'expires_at' => time() + $expiresIn - 300 // Subtract 5 minutes for safety
        ];
        file_put_contents($this->tokenCacheFile, json_encode($cache));
    }
    
    public function getToken() {
        // // Try to get cached token first
        // $cachedToken = $this->getCachedToken();
        // if ($cachedToken) {
        //     return $cachedToken;
        // }
        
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
        
        // Cache the token
        $this->saveTokenToCache($tokenData['access_token'], $tokenData['expires_in'] ?? 3600);
        
        return $tokenData['access_token'];
    }
}

class ExternalAPIClient {
    private $tokenManager;
    private $baseUrl;
    
    public function __construct($baseUrl = null) {
        $this->tokenManager = new APITokenManager();
        $this->baseUrl = $baseUrl ?: getenv('EXTERNAL_API_BASE_URL');
    }
    
    public function makeAuthenticatedRequest($endpoint, $method = 'GET', $data = null) {
        $token = $this->tokenManager->getToken();
        
        $ch = curl_init();
        $url = $this->baseUrl . $endpoint;
        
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
            'data' => json_decode($response, true)
        ];
    }
}

function buildEmailContent($data) {
    $html = '<html><body>';
    $html .= '<h2>New Contact Form Submission</h2>';
    $html .= '<table style="border-collapse: collapse; width: 100%;">';
    
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Full Name:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['fullName']) . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Email:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['email']) . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Phone:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['phone'] ?? 'N/A') . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Subject:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['subject']) . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Inquiry Type:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['inquiryType'] ?? 'N/A') . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Company Name:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['companyName'] ?? 'N/A') . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Company Website:</td><td style="padding: 8px; border: 1px solid #ddd;">' . htmlspecialchars($data['companyWebsite'] ?? 'N/A') . '</td></tr>';
    $html .= '<tr><td style="padding: 8px; border: 1px solid #ddd; font-weight: bold;">Message:</td><td style="padding: 8px; border: 1px solid #ddd;">' . nl2br(htmlspecialchars($data['message'] ?? '')) . '</td></tr>';
    
    $html .= '</table>';
    $html .= '</body></html>';
    
    return $html;
}

function sendEmail($emailData) {
    try {
        // Validate required fields for contact form
        if (empty($emailData['fullName']) || empty($emailData['email']) || empty($emailData['subject'])) {
            return [
                'success' => false,
                'error' => 'Missing required fields: fullName, email, and subject are required',
                'status' => 400
            ];
        }

        $emailPayload = [
            'from' => [
                'email' => getenv('FROM_EMAIL'),
                'name'  => 'Info'
            ],
            'to' => [
                [
                    'email' => getenv('TO_EMAIL'),
                    'name'  => 'Info'
                ]
            ],
            'reply_to' => [
                'email' => $emailData['email'],
                'name'  => $emailData['fullName']
            ],
            'subject' => $emailData['subject'] ?? 'New Contact Form Submission',
            'text'    => $emailData['message'] ?? '',
            'html'    => buildEmailContent($emailData),
            'attachments' => [] // leave empty for now
        ];

        echo "print_r emailPayload: ".json_encode($emailPayload);

        // Get token
        $tokenManager = new APITokenManager();
        $token = $tokenManager->getToken();

        $emailApiBaseUrl = getenv('EMAIL_API_BASE_URL');
        $appId = getenv('EMAIL_APP_ID');
        $url = rtrim($emailApiBaseUrl, '/') . '/v1/SendEmail';

        print_r("print_r url: ".$url);

        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ];

        echo "print_r headers: ".json_encode($headers);

        if ($appId) {
            $headers[] = 'AppId: ' . $appId;
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($emailPayload),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = $response === false ? curl_error($ch) : null;
        curl_close($ch);

        $result = [
            'status' => $httpCode,
            'data'   => json_decode($response, true),
            'raw'    => $response,
            'error'  => $error
        ];

        echo "print_r result: ".$result;

        // Treat 200, 201, 202 as success
        if (in_array($httpCode, [200, 201, 202])) {
            return [
                'success' => true,
                'message' => $httpCode === 202 
                    ? 'Email request accepted (queued for sending)' 
                    : 'Email sent successfully',
                'status'  => $httpCode,
                'data'    => $result['data'] ?? null
            ];
        } else {
            return [
                'success' => false,
                'error'   => $error ?: 'Failed to send email',
                'status'  => $httpCode,
                'data'    => $result['data'] ?? null,
                'raw'     => $response
            ];
        }

    } catch (Exception $e) {
        return [
            'success' => false,
            'error'   => $e->getMessage(),
            'status'  => 500
        ];
    }
}



// Handle requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = json_decode(file_get_contents("php://input"), true);
        
        // Check if this is a contact form request
        if (isset($data['fullName']) && isset($data['email']) && isset($data['subject'])) {
            // Handle email sending
            $emailResult = sendEmail($data);
            echo json_encode($emailResult);
        } else {
            // Handle API proxy request
            $apiClient = new ExternalAPIClient();
            
            // Example: Forward request to external API
            $endpoint = $data['endpoint'] ?? '/api/data';
            $method = $data['method'] ?? 'GET';
            $requestData = $data['data'] ?? null;
            
            $result = $apiClient->makeAuthenticatedRequest($endpoint, $method, $requestData);
            
            http_response_code($result['status']);
            echo json_encode($result['data']);
        }
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Example: Get data from external API
    try {
        $apiClient = new ExternalAPIClient();
        $endpoint = $_GET['endpoint'] ?? '/api/data';
        
        $result = $apiClient->makeAuthenticatedRequest($endpoint, 'GET');
        
        http_response_code($result['status']);
        echo json_encode($result['data']);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
