<?php
include 'databaseconnection.php'; // ⬅ Connect to your 'univent' database

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // or include PHPMailer manually

// 1. Get form data
$name   = $_POST['recipient_name'] ?? '';
$email  = $_POST['recipient_email'] ?? '';
$design = $_POST['certificate_design'] ?? '';
$event  = $_POST['event_name'] ?? '';

// 2. Validate
if (!$name || !$email || !$design || !$event) {
    die("All fields are required.");
}

$certificatePath = "uploads/" . basename($design);
if (!file_exists($certificatePath)) {
    die("Selected certificate file not found.");
}

// 3. Prepare email
$mail = new PHPMailer(true);
try {
    // SMTP Setup (only configured once in code)
    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username   = 'youradminemail@gmail.com';      // SET YOUR ADMIN EMAIL
    $mail->Password   = 'yourapppassword';               // SET GMAIL APP PASSWORD
    $mail->SMTPSecure = 'tls';
    $mail->Port       = 587;

    // Recipients
    $mail->setFrom('youradminemail@gmail.com', 'UNIVENT Certificates');
    $mail->addAddress($email, $name);

    // Attachments
    $mail->addAttachment($certificatePath, 'Certificate.jpg');

    // Email Content
    $mail->isHTML(true);
    $mail->Subject = "Certificate of Participation - $event";
    $mail->Body    = "
        <p>Dear <strong>$name</strong>,</p>
        <p>Thank you for participating in <strong>$event</strong>.</p>
        <p>Please find your certificate attached.</p>
        <br><p>Regards,<br><b>UNIVENT Team</b></p>
    ";

    $mail->send();
    echo "<h2>✅ Certificate sent successfully to <strong>$email</strong>!</h2>";
    echo "<a href='generate_certificates.php'>← Back to Generator</a>";
} catch (Exception $e) {
    echo "❌ Error sending certificate: {$mail->ErrorInfo}";
}
?>
