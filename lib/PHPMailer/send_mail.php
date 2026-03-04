<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ✅ MANUAL INCLUDE (Composer ছাড়া)
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';
require __DIR__ . '/PHPMailer/src/Exception.php';

function sendOTP($email, $otp, $name) {

    // Development mode removed for production

    try {
        $mail = new PHPMailer(true);

        // 🔐 SMTP CONFIG
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'safayatahmodrumman22@gmail.com';
        $mail->Password   = 'cose xenq bujb yeoy'; // Gmail App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // 📨 Email
        $mail->setFrom('safayatahmodrumman22@gmail.com', 'Authentication System');
        $mail->addAddress($email, $name);

        $mail->isHTML(true);
        $mail->Subject = 'Email Verification OTP';
        $mail->Body    = "
            <h2>Email Verification</h2>
            <p>Hi {$name},</p>
            <p>Your OTP is <strong>{$otp}</strong></p>
            <p>Expires in 5 minutes.</p>
        ";
        $mail->AltBody = "Hi {$name}, Your OTP is {$otp}. Expires in 5 minutes.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage());
        return false;
    }
}
