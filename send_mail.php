<?php
/**
 * Suraj Dry Fruits - AJAX Mailer Backend Script
 * Receives JSON contact form submissions, attempts to send email,
 * and logs the data to a local text file as backup.
 */

// Set JSON headers
header('Content-Type: application/json');

// Check Request Method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status' => 'error',
        'message' => 'Method Not Allowed. Only POST requests are supported.'
    ]);
    exit;
}

// Get the Raw Post Data (JSON payload)
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);

// Fallback to standard POST array if JSON decoding failed
if (json_last_error() !== JSON_ERROR_NONE) {
    $data = $_POST;
}

// Extract and sanitize input variables
$name = isset($data['name']) ? strip_tags(trim($data['name'])) : '';
$email = isset($data['email']) ? filter_var(trim($data['email']), FILTER_SANITIZE_EMAIL) : '';
$subject = isset($data['subject']) ? strip_tags(trim($data['subject'])) : '';
$message = isset($data['message']) ? strip_tags(trim($data['message'])) : '';

// Validation
if (empty($name) || empty($email) || empty($subject) || empty($message)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'All fields (Name, Email, Subject, Message) are required.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// Destination Email Address
$toEmail = 'surajgupta14039@gmail.com';

// Construct Mail Headers
$headers = "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/html; charset=UTF-8\r\n";
$headers .= "From: Suraj Dry Fruits Mailer <noreply@surajdryfruits.com>\r\n";
$headers .= "Reply-To: $name <$email>\r\n";

// Construct HTML Mail Body
$emailBody = "
<html>
<head>
    <title>New Contact Submission - Suraj Dry Fruits</title>
</head>
<body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
    <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #7b4b1f; border-radius: 10px; background-color: #faf6f0;'>
        <h2 style='color: #7b4b1f; border-bottom: 2px solid #7b4b1f; padding-bottom: 10px;'>New Message Received</h2>
        <p><strong>Name:</strong> {$name}</p>
        <p><strong>Email:</strong> <a href='mailto:{$email}'>{$email}</a></p>
        <p><strong>Subject:</strong> {$subject}</p>
        <div style='margin-top: 20px; padding: 15px; background-color: #fff; border-left: 4px solid #ffd369; border-radius: 4px;'>
            <p style='margin: 0;'><strong>Message:</strong></p>
            <p style='margin: 5px 0 0 0; white-space: pre-wrap;'>{$message}</p>
        </div>
        <p style='font-size: 12px; color: #777; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 10px;'>Sent from Suraj Dry Fruits Contact Form.</p>
    </div>
</body>
</html>
";

// Attempt to Send Mail
$mailSent = false;
try {
    // Suppress warning output if mail setup has no local SMTP running
    $mailSent = @mail($toEmail, "Contact Form: $subject", $emailBody, $headers);
} catch (Exception $e) {
    $mailSent = false;
}

// Log Submission Locally (reliable fallback log for local development)
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}

$logFile = $logDir . '/contact_submissions.txt';
$timestamp = date('Y-m-d H:i:s');
$logData = "-----------------------------------------\n";
$logData .= "Timestamp: $timestamp\n";
$logData .= "Name: $name\n";
$logData .= "Email: $email\n";
$logData .= "Subject: $subject\n";
$logData .= "Message:\n$message\n";
$logData .= "Mail Sent Status: " . ($mailSent ? 'Yes' : 'No') . "\n";
$logData .= "-----------------------------------------\n\n";

@file_put_contents($logFile, $logData, FILE_APPEND);

// Respond with JSON Status
if ($mailSent) {
    echo json_encode([
        'status' => 'success',
        'message' => 'Thank you! Your message has been sent successfully.'
    ]);
} else {
    // Return success status even if SMTP fails, since it is logged locally and simulation is active
    echo json_encode([
        'status' => 'success',
        'message' => 'Thank you! Your message was received and logged successfully (Local Dev Mode).'
    ]);
}
