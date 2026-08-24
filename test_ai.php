<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>AI Connectivity Diagnostic</h2>";

// 1. Check if config/local.php exists
$localConfig = __DIR__ . '/config/local.php';
echo "<strong>1. Checking config/local.php:</strong> ";
if (is_readable($localConfig)) {
    echo "<span style='color:green;font-weight:bold;'>Found and readable</span><br>";
    $config = require $localConfig;
    echo "Gemini Key Status: " . (empty($config['gemini_api_key']) ? "<span style='color:red'>Missing</span>" : "<span style='color:green'>Configured</span>") . "<br>";
    echo "Groq Key Status: " . (empty($config['groq_api_key']) ? "<span style='color:red'>Missing</span>" : "<span style='color:green'>Configured</span>") . "<br>";
} else {
    echo "<span style='color:red;font-weight:bold;'>NOT FOUND or NOT READABLE at $localConfig</span><br>";
    $config = [];
}

// 2. Check cURL support
echo "<br><strong>2. Checking cURL Support:</strong> " . (function_exists('curl_init') ? "<span style='color:green;font-weight:bold;'>Enabled</span>" : "<span style='color:red;font-weight:bold;'>Disabled</span>") . "<br>";

// 3. Test Connection to Groq
if (function_exists('curl_init') && !empty($config['groq_api_key'])) {
    echo "<h3>3. Testing Groq API connection...</h3>";
    $apiKey = trim($config['groq_api_key']);
    $url = 'https://api.groq.com/openai/v1/chat/completions';
    
    $payload = [
        'model' => 'openai/gpt-oss-120b',
        'messages' => [
            ['role' => 'user', 'content' => 'Hello']
        ],
        'max_tokens' => 10
    ];
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    echo "Groq API Status:<br>";
    if ($err) {
        echo "<span style='color:red;font-weight:bold;'>cURL Error: $err</span><br>";
    } else {
        echo "HTTP Status Code: <strong>$status</strong><br>";
        echo "Response snippet:<br><pre style='background:#f4f4f4;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars(substr($response, 0, 800)) . "</pre>";
    }
}

// 4. Test Connection to Gemini
if (function_exists('curl_init') && !empty($config['gemini_api_key'])) {
    echo "<h3>4. Testing Gemini API connection...</h3>";
    $apiKey = trim($config['gemini_api_key']);
    
    // We will list the models instead to see if the key is valid and what models are available
    $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . $apiKey;
    
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 15
    ]);
    
    $response = curl_exec($curl);
    $err = curl_error($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    
    echo "Gemini API ListModels Status:<br>";
    if ($err) {
        echo "<span style='color:red;font-weight:bold;'>cURL Error: $err</span><br>";
    } else {
        echo "HTTP Status Code: <strong>$status</strong><br>";
        echo "Response snippet:<br><pre style='background:#f4f4f4;padding:10px;border:1px solid #ddd;'>" . htmlspecialchars(substr($response, 0, 800)) . "</pre>";
    }
}
?>
