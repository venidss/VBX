<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

/** Send initial or corrected teacher login credentials. */
function send_teacher_credentials_email($toEmail, $fullname, $username, $password)
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = getenv('MAIL_USERNAME') ?: 'asibormarkvincent@gmail.com';
        $mail->Password = getenv('MAIL_PASSWORD') ?: 'ajle ilxe ohwg pdtm';
        $encryption = getenv('MAIL_ENCRYPTION') ?: 'tls';
        $mail->SMTPSecure = $encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) (getenv('MAIL_PORT') ?: 587);
        $mail->setFrom(getenv('MAIL_FROM_ADDRESS') ?: $mail->Username, getenv('MAIL_FROM_NAME') ?: 'VB Explorer E-Learning');
        $mail->addAddress($toEmail, $fullname);
        $mail->isHTML(true);
        $mail->Subject = 'VB Explorer Teacher Account Credentials';
        $safeName = htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8');
        $safeUsername = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');
        $safePassword = htmlspecialchars($password, ENT_QUOTES, 'UTF-8');
        $mail->Body = "<div style='font-family:Arial,sans-serif;max-width:540px;margin:auto;padding:28px;border:1px solid #e8e8e8;border-radius:14px'><h2 style='color:#6A5AE0'>VB Explorer</h2><p>Hello {$safeName}, your teacher account is ready.</p><p><strong>Username:</strong> {$safeUsername}<br><strong>Temporary password:</strong> {$safePassword}</p><p>Sign in to VB Explorer and change your password after logging in.</p></div>";
        $mail->AltBody = "Hello {$fullname}, your VB Explorer teacher account is ready. Username: {$username}. Temporary password: {$password}. Please change your password after logging in.";
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Teacher credentials email failed: ' . $mail->ErrorInfo);
        return $mail->ErrorInfo;
    }
}

/**
 * Sends a verification code email using Gmail SMTP.
 * 
 * @param string $toEmail Recipient email address
 * @param string $code Verification code (usually 6 digits)
 * @return bool True if sent successfully, false otherwise
 */
function send_verification_email($toEmail, $code)
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth = true;

        // Credentials (prefer environment variables)
        $mail->Username = getenv('MAIL_USERNAME') ?: 'asibormarkvincent@gmail.com';
        $mail->Password = getenv('MAIL_PASSWORD') ?: 'ajle ilxe ohwg pdtm';
        $enc = getenv('MAIL_ENCRYPTION') ?: 'tls';
        $mail->SMTPSecure = ($enc === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = intval(getenv('MAIL_PORT') ?: 587);

        // Recipients
        $fromAddr = getenv('MAIL_FROM_ADDRESS') ?: $mail->Username;
        $fromName = getenv('MAIL_FROM_NAME') ?: 'VB Explorer E-Learning';
        $mail->setFrom($fromAddr, $fromName);
        $mail->addAddress($toEmail);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'VB Explorer - Verification Code';

        // Premium HTML Email Template
        $currentYear = date('Y');
        $mail->Body = "
        <div style=\"font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; max-width: 550px; margin: 0 auto; padding: 30px; border: 1px solid #e8e8e8; border-radius: 16px; background-color: #ffffff; box-shadow: 0 4px 12px rgba(0,0,0,0.03);\">
            <div style=\"text-align: center; margin-bottom: 25px;\">
                <div style=\"display: inline-block; padding: 12px 24px; background: linear-gradient(135deg, #6A5AE0, #4F8CFF); border-radius: 12px; color: #ffffff; font-weight: bold; font-size: 20px; letter-spacing: 0.5px;\">
                    VB Explorer
                </div>
                <div style=\"margin-top: 10px; color: #888888; font-size: 12px; text-transform: uppercase; letter-spacing: 1.5px;\">E-Learning Portal</div>
            </div>
            
            <h2 style=\"color: #1a1a1a; font-size: 20px; font-weight: 600; margin-top: 0; text-align: center;\">Verify Your Email Address</h2>
            <p style=\"color: #555555; font-size: 15px; line-height: 1.6; margin-bottom: 20px; text-align: center;\">
                Thank you for registering. Please use the verification code below to complete your sign-up process:
            </p>
            
            <div style=\"text-align: center; margin: 30px 0;\">
                <span style=\"display: inline-block; font-size: 32px; font-weight: 700; letter-spacing: 6px; color: #6A5AE0; background-color: #f3f0ff; padding: 14px 28px; border-radius: 12px; border: 1.5px dashed #6A5AE0;\">
                    $code
                </span>
            </div>
            
            <p style=\"color: #666666; font-size: 14px; line-height: 1.5; margin-bottom: 20px; text-align: center;\">
                This verification code is valid for 5 minutes. If you did not request this, please disregard this email.
            </p>
            
            <hr style=\"border: none; border-top: 1px solid #eeeeee; margin: 30px 0;\">
            
            <div style=\"text-align: center; color: #999999; font-size: 11px;\">
                © {$currentYear} VB Explorer. All rights reserved.<br>
                This is an automated security message. Please do not reply.
            </div>
        </div>
        ";

        $mail->AltBody = "Your VB Explorer verification code is: $code. This code is valid for 5 minutes.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Verification Email failed to send. Error: " . $mail->ErrorInfo);
        return $mail->ErrorInfo; // Return the actual error for debugging
    }
}

/**
 * Sends a password reset code email using Gmail SMTP.
 *
 * @param string $toEmail   Recipient email address
 * @param string $fullname  Recipient's full name
 * @param string $code      6-digit reset code
 * @return true|string      True on success, error string on failure
 */
function send_password_reset_email($toEmail, $fullname, $code)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = getenv('MAIL_USERNAME') ?: 'asibormarkvincent@gmail.com';
        $mail->Password = getenv('MAIL_PASSWORD') ?: 'ajle ilxe ohwg pdtm';
        $enc = getenv('MAIL_ENCRYPTION') ?: 'tls';
        $mail->SMTPSecure = ($enc === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = intval(getenv('MAIL_PORT') ?: 587);

        $fromAddr = getenv('MAIL_FROM_ADDRESS') ?: $mail->Username;
        $fromName = getenv('MAIL_FROM_NAME') ?: 'VB Explorer E-Learning';
        $mail->setFrom($fromAddr, $fromName);
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'VB Explorer – Password Reset Code';
        $currentYear = date('Y');
        $mail->Body = "
        <div style=\"font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;max-width:550px;margin:0 auto;padding:30px;border:1px solid #e8e8e8;border-radius:16px;background:#ffffff;box-shadow:0 4px 12px rgba(0,0,0,0.03);\">
            <div style=\"text-align:center;margin-bottom:25px;\">
                <div style=\"display:inline-block;padding:12px 24px;background:linear-gradient(135deg,#6A5AE0,#4F8CFF);border-radius:12px;color:#fff;font-weight:bold;font-size:20px;letter-spacing:0.5px;\">VB Explorer</div>
                <div style=\"margin-top:10px;color:#888;font-size:12px;text-transform:uppercase;letter-spacing:1.5px;\">E-Learning Portal</div>
            </div>
            <h2 style=\"color:#1a1a1a;font-size:20px;font-weight:600;margin-top:0;text-align:center;\">Password Reset Request</h2>
            <p style=\"color:#555;font-size:15px;line-height:1.6;margin-bottom:20px;text-align:center;\">
                Hi <strong>$fullname</strong>, use the code below to reset your password. It expires in <strong>5 minutes</strong>.
            </p>
            <div style=\"text-align:center;margin:30px 0;\">
                <span style=\"display:inline-block;font-size:32px;font-weight:700;letter-spacing:6px;color:#6A5AE0;background:#f3f0ff;padding:14px 28px;border-radius:12px;border:1.5px dashed #6A5AE0;\">
                    $code
                </span>
            </div>
            <p style=\"color:#666;font-size:14px;line-height:1.5;margin-bottom:20px;text-align:center;\">
                If you did not request a password reset, please ignore this email. Your password will remain unchanged.
            </p>
            <hr style=\"border:none;border-top:1px solid #eee;margin:30px 0;\">
            <div style=\"text-align:center;color:#999;font-size:11px;\">
                © {$currentYear} VB Explorer. All rights reserved.<br>This is an automated security message. Please do not reply.
            </div>
        </div>
        ";
        $mail->AltBody = "Hi $fullname, your VB Explorer password reset code is: $code. It expires in 5 minutes. If you did not request this, please ignore this email.";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Password Reset Email failed: ' . $mail->ErrorInfo);
        return $mail->ErrorInfo;
    }
}

