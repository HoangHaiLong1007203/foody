<?php
// Thêm các file cần thiết của PHPMailer
require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/PHPMailer/src/PHPMailer.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/PHPMailer/src/SMTP.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/lib/PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Hàm gửi email bằng PHPMailer
function sendEmail($to, $subject, $message, $fromName = 'WebSaler', $fromEmail = 'no-reply@websaler.com') {
    // Cấu hình email
    $mailHost = 'smtp.gmail.com';
    $mailUsername = 'convitcon12345678@gmail.com';
    $mailPassword = 'zify fuqr biny lioj'; // Mật khẩu ứng dụng nếu sử dụng Gmail
    $mailPort = 587;
    $mailEncryption = 'tls';
    
    // Khởi tạo PHPMailer
    $mail = new PHPMailer(true);
    
    try {
        // Cài đặt server
        $mail->isSMTP();
        $mail->Host = $mailHost;
        $mail->SMTPAuth = true;
        $mail->Username = $mailUsername;
        $mail->Password = $mailPassword;
        $mail->SMTPSecure = $mailEncryption;
        $mail->Port = $mailPort;
        $mail->CharSet = 'UTF-8';
        
        // Người gửi và người nhận
        $mail->setFrom($fromEmail, $fromName);
        $mail->addAddress($to);
        
        // Nội dung
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $message;
        $mail->AltBody = strip_tags(str_replace('<br>', "\n", $message));
        
        // Gửi email
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Email could not be sent. Error: ' . $mail->ErrorInfo);
        return false;
    }
} 