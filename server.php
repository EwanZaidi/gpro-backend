<?php

$allowed_origins = [
    "https://gprotechnologies.com",
    "https://staging.gprotechnologies.com"
];

if (isset($_SERVER['HTTP_ORIGIN']) && in_array($_SERVER['HTTP_ORIGIN'], $allowed_origins)) {
    header("Access-Control-Allow-Origin: " . $_SERVER['HTTP_ORIGIN']);
    header("Access-Control-Allow-Methods: POST, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type");
}

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require __DIR__ . '/../vendor/autoload.php'; // Composer autoload
use SendGrid\Mail\Mail;

// Load .env
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        putenv(trim($line));
    }
}
loadEnv(__DIR__ . '/../.env');

// Handle POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Read JSON input
    $data = json_decode(file_get_contents("php://input"), true);

    $fullName = htmlspecialchars($data['fullName'] ?? '');
    $email     = htmlspecialchars($data['email'] ?? '');
    $phone     = htmlspecialchars($data['phone'] ?? '');
    $subject   = htmlspecialchars($data['subject'] ?? '');
    $message   = nl2br(htmlspecialchars($data['message'] ?? ''));
    $inquiryType = htmlspecialchars($data['inquiryType'] ?? '');
    $companyName = htmlspecialchars($data['companyName'] ?? '');
    $companyWebsite = htmlspecialchars($data['companyWebsite'] ?? '');

    $emailObj = new Mail();
    $emailObj->setFrom(getenv('FROM_EMAIL'));
    $emailObj->setReplyTo($email);
    $emailObj->addTo(getenv('TO_EMAIL'));
    $emailObj->setTemplateId(getenv('SENDGRID_TEMPLATE_ID'));
    $emailObj->addDynamicTemplateDatas([
        "fullName" => $fullName,
        "email" => $email,
        "phone" => $phone,
        "subject" => $subject,
        "message" => $message,  
        "inquiryType" => $inquiryType,
        "companyName" => $companyName,
        "companyWebsite" => $companyWebsite
    ]);

    $sendgrid = new \SendGrid(getenv('SENDGRID_API_KEY'));

    try {
        $response = $sendgrid->send($emailObj);
        echo json_encode(["success" => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(["success" => false, "error" => $e->getMessage()]);
    }
}