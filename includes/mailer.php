<?php
/**
 * SMTP Configuration and Mailer Helper
 *
 * To use Gmail SMTP:
 * 1. Enable 2-Factor Authentication on your Google Account.
 * 2. Create an 'App Password' (Google Account -> Security -> App passwords).
 * 3. Fill in the credentials below.
 */

// Load PHPMailer if it exists (via Composer)
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * Send an email using SMTP or fallback to PHP mail()
 */
function sendEmail($to, $subject, $message) {
    // --- SMTP CONFIGURATION ---
    $isDevelopment = true; // Set to true to display codes on screen for testing
    $useSMTP = false; // Set to true to use SMTP
    $smtpHost = 'smtp.gmail.com';
    $smtpPort = 465; // 465 for SSL or 587 for TLS
    $smtpSecure = PHPMailer::ENCRYPTION_SMTPS; // ENCRYPTION_SMTPS or ENCRYPTION_STARTTLS
    $smtpUser = 'your-email@gmail.com';
    $smtpPass = 'your-app-password';
    $fromEmail = 'noreply@hardwarestore.com';
    $fromName = 'Hardware Store System';
    // --------------------------

    if ($isDevelopment) {
        $_SESSION['last_email_message'] = $message;
    }

    // If SMTP is not configured or PHPMailer is missing, fallback to mail()
    if (!$useSMTP || !class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $headers = "From: $fromName <$fromEmail>\r\n";
        $headers .= "Reply-To: $fromEmail\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

        $sent = @mail($to, $subject, $message, $headers);

        // In development mode, we want to proceed even if mail() fails
        return $sent || $isDevelopment;
    }

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = $smtpSecure;
        $mail->Port       = $smtpPort;

        // Recipients
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(false);
        $mail->Subject = $subject;
        $mail->Body    = $message;

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: {$mail->ErrorInfo}");
        return $isDevelopment;
    } catch (\Throwable $e) {
        error_log("Mailer Error: " . $e->getMessage());
        return $isDevelopment;
    }
}
?>
