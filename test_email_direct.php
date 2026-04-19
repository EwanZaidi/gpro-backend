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
    
    public function __construct() {
        $this->tokenUrl = getenv('TOKEN_API_URL');
        $this->clientId = getenv('API_CLIENT_ID');
        $this->clientSecret = getenv('API_CLIENT_SECRET');
        $this->scope = getenv('API_SCOPE');
    }
    
    public function getToken() {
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

echo "Testing Email Sending Directly with Bearer Token\n";
echo "===============================================\n\n";

try {
    // Get fresh token
    $tokenManager = new APITokenManager();
    $token = $tokenManager->getToken();
    echo "✅ Token obtained successfully\n";
    echo "Token: " . substr($token, 0, 50) . "...\n\n";
    
    // Prepare email data
    $contactData = [
        "fullName" => "Ewan Zaidi",
        "email" => "ewanzaidi92@gmail.com",
        "phone" => "+60123456789",
        "subject" => "Test Contact Form",
        "message" => "This is a test message from the contact form.\n\nIt has multiple lines.\n\nBest regards,\nEwan",
        "inquiryType" => "General Inquiry",
        "companyName" => "Test Company",
        "companyWebsite" => "https://testcompany.com"
    ];
    
    // Transform to email API format
    $emailPayload = [
        'fromAddress' => getenv('FROM_EMAIL'),
        'fromName' => $contactData['fullName'],
        'subject' => $contactData['subject'],
        'htmlContent' => buildEmailContent($contactData),
        'toEmails' => [getenv('TO_EMAIL')],
        'ccEmails' => [],
        'bccEmails' => []
    ];
    
    echo "Email Payload:\n";
    echo json_encode($emailPayload, JSON_PRETTY_PRINT) . "\n\n";
    
    // Send email with Bearer token
    $emailApiBaseUrl = getenv('EMAIL_API_BASE_URL');
    $url = $emailApiBaseUrl . '/v1/sendmail';
    
    echo "Sending to: " . $url . "\n";
    echo "Authorization: Bearer " . substr($token, 0, 50) . "...\n\n";
    
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($emailPayload),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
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
    } else {
        echo "Response: " . $response . "\n";
        
        if ($httpCode === 200 || $httpCode === 201) {
            echo "✅ SUCCESS: Email sent successfully!\n";
        } else {
            echo "❌ FAILED: HTTP " . $httpCode . "\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}
