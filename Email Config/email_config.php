
<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ==========================================
// 1. LOAD PHPMailer AUTOLOAD
// ==========================================

$autoloadPath = __DIR__ . '/vendor/autoload.php';

if (!file_exists($autoloadPath)) {
    error_log("PHPMailer autoload file not found: " . $autoloadPath);
} else {
    require_once $autoloadPath;
}

// ==========================================
// 2. GMAIL SMTP CONFIGURATION
// ==========================================

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);

// Gantikan dengan Gmail yang digunakan untuk menghantar email
define('SMTP_USERNAME', 'thehallz.booking@gmail.com');

// Gantikan dengan Google App Password (16 characters)
define('SMTP_APP_PASSWORD', 'yqxt gmig ttgh idiz');

define('MAIL_FROM_EMAIL', SMTP_USERNAME);
define('MAIL_FROM_NAME', 'TheHallz');

// ==========================================
// 3. SEND EMAIL FUNCTION
// ==========================================

function sendEmail(
    string $toEmail,
    string $toName,
    string $subject,
    string $htmlBody,
    ?string $plainBody = null,
    ?string &$errorMsg = null
): bool {

    $errorMsg = null;

    // Check PHPMailer availability
    if (!class_exists(PHPMailer::class)) {
        $errorMsg = 'PHPMailer is not installed or autoload failed.';
        error_log('[TheHallz] ' . $errorMsg);
        return false;
    }

    // Check recipient email
    if (empty($toEmail) || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Invalid or missing recipient email address.';
        error_log('[TheHallz] ' . $errorMsg);
        return false;
    }

    $mail = new PHPMailer(true);

    try {

        // SMTP Settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = str_replace(' ', '', SMTP_APP_PASSWORD);
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Email Settings
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(
            MAIL_FROM_EMAIL,
            MAIL_FROM_NAME
        );

        $mail->addAddress(
            $toEmail,
            !empty($toName) ? $toName : $toEmail
        );

        $mail->addReplyTo(
            MAIL_FROM_EMAIL,
            MAIL_FROM_NAME
        );

        // Email Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;

        $mail->AltBody = $plainBody ?? strip_tags(
            str_replace(
                ['<br>', '<br/>', '<br />', '</p>'],
                "\n",
                $htmlBody
            )
        );

        // Send Email
        $mail->send();

        return true;

    } catch (Exception $e) {

        $errorMsg = $mail->ErrorInfo ?: $e->getMessage();

        error_log(
            '[TheHallz Mailer Error] Failed to send email to '
            . $toEmail . ': ' . $errorMsg
        );

        return false;
    }
}
