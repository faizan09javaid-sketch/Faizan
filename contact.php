<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

$recipientEmail = 'faizan09javaid@gmail.com';
$recipientName = 'Faizan';

$senderEmail = '';
$senderPassword = '';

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
    header('Location: index.html#contact');
    exit;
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
    echo 'Mail credentials not found. Check config.php';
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

    $mail->setFrom($senderEmail, 'Portfolio Contact Form');
    $mail->addReplyTo($email, $name);
    $mail->addAddress($recipientEmail, $recipientName);

    $mail->isHTML(true);
    $mail->Subject = 'New contact message from ' . $name;

    $mail->Body = '<h2>New Portfolio Contact Message</h2>' .
        '<p><strong>Name:</strong> ' . htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' .
        '<p><strong>Email:</strong> ' . htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' .
        '<p><strong>Phone:</strong> ' . htmlspecialchars($phone, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' .
        '<p><strong>Service:</strong> ' . htmlspecialchars($service, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' .
        '<p><strong>Message:</strong><br>' . nl2br(htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) . '</p>';

    $mail->AltBody = "Name: $name\nEmail: $email\nPhone: $phone\nService: $service\n\nMessage:\n$message";

    $mail->send();
    redirect('success');
} catch (Exception $e) {
    error_log('Contact mail error: ' . $mail->ErrorInfo);
    redirect('error');
}
