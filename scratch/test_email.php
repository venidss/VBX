<?php
require_once __DIR__ . '/../lib/email_helper.php';

echo "Sending test email to venidagilbert916@gmail.com...\n";
$success = send_verification_email('venidagilbert916@gmail.com', '123456');

if ($success) {
    echo "SUCCESS: Email sent successfully!\n";
} else {
    echo "FAILED: Email could not be sent.\n";
}
