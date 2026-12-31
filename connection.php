<?php

/**
 * E-CareHub
 * Database Connection and Email Verification
 *
 * Configuration is loaded from environment variables.
 * Never commit passwords or private credentials.
 */

require_once __DIR__ . '/vendor/autoload.php';

// =============================================
// 01. DATABASE CONFIGURATION
// =============================================

$host = getenv('DB_HOST') ?: 'localhost';
$db = getenv('DB_NAME') ?: 'ecarehub';
$user = getenv('DB_USER');
$pass = getenv('DB_PASSWORD');
$charset = 'utf8mb4';

if ($user === false || $pass === false) {
    throw new RuntimeException(
        'Database credentials are not configured.'
    );
}

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('E-CareHub database connection failed.');

    throw new RuntimeException(
        'Unable to connect to the database.'
    );
}

// =============================================
// 02. EMAIL VERIFICATION SERVICE
// =============================================

function sendVerificationEmail($to, $otp)
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $smtpUsername = getenv('SMTP_USERNAME');
    $smtpPassword = getenv('SMTP_PASSWORD');

    if (!$smtpUsername || !$smtpPassword) {
        error_log('SMTP credentials are not configured.');
        return false;
    }

    $safeOtp = htmlspecialchars(
        (string) $otp,
        ENT_QUOTES,
        'UTF-8'
    );

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    try {
        // SMTP configuration
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUsername;
        $mail->Password = $smtpPassword;
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = 0;

        // Sender and recipient
        $mail->setFrom($smtpUsername, 'E-CareHub');
        $mail->addAddress($to);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'E-CareHub | Email Verification';

        $mail->Body = "
        <div style='font-family:Arial,sans-serif;
                    max-width:600px;
                    margin:auto;
                    background:#f8fafc;
                    padding:25px;'>

            <div style='background:#1d4ed8;
                        padding:25px;
                        text-align:center;
                        color:white;
                        border-radius:10px;'>

                <h1>E-CareHub</h1>
                <p>Healthcare Management Platform</p>

            </div>

            <div style='background:white;
                        padding:30px;
                        margin-top:15px;
                        border-radius:10px;'>

                <h2>Email Verification</h2>

                <p>Your verification code is:</p>

                <div style='background:#eff6ff;
                            color:#1d4ed8;
                            padding:20px;
                            font-size:32px;
                            font-weight:bold;
                            text-align:center;
                            letter-spacing:8px;
                            border-radius:8px;'>
                    $safeOtp
                </div>

                <p>This code will expire in 10 minutes.</p>

                <p>If you did not request this code,
                   please ignore this email.</p>

                <hr style='border:0;
                           border-top:1px solid #e2e8f0;'>

                <p style='color:#64748b;font-size:12px;'>
                    E-CareHub | Email Verification Service
                </p>

            </div>
        </div>";

        $mail->AltBody =
            "Your E-CareHub verification code is: "
            . $otp
            . "\nThis code will expire in 10 minutes.";

        $mail->send();

        return true;

    } catch (\Exception $e) {
        error_log('E-CareHub email verification failed.');
        return false;
    }
}
