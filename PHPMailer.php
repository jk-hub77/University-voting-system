<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function sendVoteReceipt($recipientEmail, $receiptCode, $studentName) {
    $mail = new PHPMailer(true);

    try {
        // SMTP SETTINGS
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; 
        $mail->SMTPAuth   = true;
        $mail->Username   = 'yourgmail@gmail.com';   // YOUR EMAIL
        $mail->Password   = 'your-app-password';     // APP PASSWORD (NOT gmail password)
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;

        // FROM + TO
        $mail->setFrom('yourgmail@gmail.com', 'University Voting System');
        $mail->addAddress($recipientEmail, $studentName);

        // EMAIL CONTENT
        $mail->isHTML(true);
        $mail->Subject = "Your Voting Receipt - University Elections";
        $mail->Body = "
            <h2>University Voting Receipt</h2>
            <p>Hello <strong>$studentName</strong>,</p>
            <p>Thank you for voting in the university elections.</p>
            <p>Your receipt code is:</p>
            <div style='
                background:#2c3e50;
                color:white;
                padding:12px;
                border-radius:5px;
                display:inline-block;
                font-size:18px;
                font-family:monospace;
            '>
                $receiptCode
            </div>
            <p>You can use this code to verify your vote was counted.</p>
            <br>
            <p>Regards,<br>University Voting System</p>
        ";

        $mail->send();
        return true;

    } catch (Exception $e) {
        return false;
    }
}
?>
