<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

$recipientEmail = 'faizan09javaid@gmail.com';
$recipientName = 'Faizan';

$senderEmail = getenv('GMAIL_USER') ?: '';
$senderPassword = getenv('GMAIL_APP_PASSWORD') ?: '';

if (file_exists(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
    if (!empty($gmailUser)) {
        $senderEmail = $gmailUser;
    }
    if (!empty($gmailPassword)) {
        $senderPassword = $gmailPassword;
    }
}

function redirect(string $status): never
{
    header('Location: index.html?status=' . rawurlencode($status) . '#contact');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('invalid');
}

$honeypot = trim((string)($_POST['website'] ?? ''));
if ($honeypot !== '') {
    redirect('invalid');
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? 'Not provided'));
$service = trim((string)($_POST['service'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $service === '' || $message === '') {
    redirect('missing');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    redirect('invalid_email');
}

if ($senderEmail === '' || $senderPassword === '') {
    http_response_code(500);
    echo 'Mail credentials are not configured. Please set GMAIL_USER and GMAIL_APP_PASSWORD in your environment or create config.php from config.example.php.';
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = $senderEmail;
    $mail->Password = $senderPassword;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
            'allow_self_signed' => false,
        ],
    ];

    $mail->setFrom($senderEmail, 'Portfolio Website');
    $mail->addReplyTo($email, $name);
    $mail->addAddress($recipientEmail, $recipientName);

    $mail->isHTML(true);
    $mail->Subject = 'New contact message from ' . $name;

    $mail->Body = sprintf(
        '<h2>New Portfolio Contact Message</h2>' .
        '<p><strong>Name:</strong> %s</p>' .
        '<p><strong>Email:</strong> %s</p>' .
        '<p><strong>Phone:</strong> %s</p>' .
        '<p><strong>Service:</strong> %s</p>' .
        '<p><strong>Message:</strong><br>%s</p>',
        htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        htmlspecialchars($service, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
    );

    $mail->AltBody = sprintf(
        "New Portfolio Contact Message\n\nName: %s\nEmail: %s\nPhone: %s\nService: %s\n\nMessage:\n%s",
        $name,
        $email,
        $phone,
        $service,
        $message
    );

    $mail->send();
    redirect('success');
} catch (Exception $e) {
    error_log('Contact mail error: ' . $mail->ErrorInfo);
    redirect('error');
}
