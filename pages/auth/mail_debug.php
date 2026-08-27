<?php
// mail_debug.php - safe debug info for SMTP environment (does NOT print passwords)
header('Content-Type: text/plain; charset=utf-8');
echo "VB Explorer SMTP environment debug\n";
echo "=================================\n\n";
// basic runtime info
echo "SAPI: " . php_sapi_name() . "\n";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "User: " . (function_exists('get_current_user') ? get_current_user() : 'unknown') . "\n";

// Environment variables (do NOT print MAIL_PASSWORD value, only whether set)
$keys = ['MAIL_HOST','MAIL_PORT','MAIL_USERNAME','MAIL_PASSWORD','MAIL_ENCRYPTION','MAIL_FROM_ADDRESS','MAIL_TEST_TO'];
foreach ($keys as $k) {
    $v = getenv($k);
    if ($k === 'MAIL_PASSWORD') {
        echo sprintf("%s: %s\n", $k, $v ? '(set)' : '(not set)');
    } else {
        echo sprintf("%s: %s\n", $k, $v === false ? '(not set)' : $v);
    }
}

// Also check apache_getenv / $_SERVER
if (function_exists('apache_getenv')) {
    echo "\napache_getenv MAIL_USERNAME: " . (apache_getenv('MAIL_USERNAME') ?: '(not set)') . "\n";
}

// Check extensions
echo "\nOpenSSL extension loaded: " . (extension_loaded('openssl') ? 'yes' : 'no') . "\n";
if (defined('OPENSSL_VERSION_TEXT')) echo "OpenSSL version: " . OPENSSL_VERSION_TEXT . "\n";

// Attempt TCP connect + STARTTLS probe to MAIL_HOST or smtp.gmail.com:587
$host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
$port = intval(getenv('MAIL_PORT') ?: 587);
echo "\nSMTP probe to $host:$port\n";
$addr = $host . ':' . $port;
$timeout = 10;
$err = 0; $errstr = '';
$fp = @stream_socket_client("tcp://$addr", $err, $errstr, $timeout);
if (!$fp) {
    echo "TCP connect: FAILED ($err) - $errstr\n";
    exit;
}
stream_set_timeout($fp, $timeout);
$read = fgets($fp, 515);
echo "Server banner: " . trim($read) . "\n";
// Send EHLO
fwrite($fp, "EHLO localhost\r\n");
$ehloResp = '';
while (!feof($fp)) {
    $line = fgets($fp, 515);
    $ehloResp .= $line;
    if (isset($line[3]) && $line[3] === ' ') break; // end of multi-line
}
echo "EHLO response:\n" . trim($ehloResp) . "\n";
// Try STARTTLS
fwrite($fp, "STARTTLS\r\n");
$stlsResp = fgets($fp, 515);
echo "STARTTLS response: " . trim($stlsResp) . "\n";

// Try enabling crypto (this will perform TLS handshake)
$cryptoOk = @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
echo "stream_socket_enable_crypto() result: ";
if ($cryptoOk === true) {
    echo "OK (TLS established)\n";
} elseif ($cryptoOk === false) {
    echo "FAILED\n";
    $meta = stream_get_meta_data($fp);
    echo "Stream meta: " . print_r($meta, true) . "\n";
} else {
    echo "UNKNOWN (returned: " . var_export($cryptoOk, true) . ")\n";
}

fwrite($fp, "QUIT\r\n");
fclose($fp);

echo "\nDone.\n";
?>