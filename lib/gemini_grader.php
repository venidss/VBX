<?php
/**
 * Server-side AI Grader for VB Explorer simulations.
 * Uses Groq API (openai/gpt-oss-120b) as primary grader (14,400 free checks/day)
 * with automatic failover to Gemini 3.6 Flash.
 */

function groqApiKey(): string {
    $key = trim((string) getenv('GROQ_API_KEY'));
    if ($key !== '') {
        return $key;
    }

    $localConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'local.php';
    if (is_readable($localConfig)) {
        $config = require $localConfig;
        if (is_array($config) && !empty($config['groq_api_key'])) {
            return trim((string) $config['groq_api_key']);
        }
    }
    return '';
}

function geminiApiKey(): string {
    $key = trim((string) getenv('GEMINI_API_KEY'));
    if ($key !== '') {
        return $key;
    }

    $localConfig = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'local.php';
    if (is_readable($localConfig)) {
        $config = require $localConfig;
        if (is_array($config) && !empty($config['gemini_api_key'])) {
            return trim((string) $config['gemini_api_key']);
        }
    }
    return '';
}

/**
 * Primary AI Grader using Groq API (openai/gpt-oss-120b)
 */
function gradeWithGroq(array $problem, string $code, string $actualOutput): array {
    $apiKey = groqApiKey();
    if ($apiKey === '' || !function_exists('curl_init')) {
        return ['success' => false, 'message' => 'Groq unconfigured'];
    }

    $context = [
        'title' => $problem['title'] ?? '',
        'task' => $problem['description'] ?? '',
        'expected_output' => $problem['expected_output'] ?? '',
        'required_rules' => $problem['validation_rules'] ?? [],
        'solution_code' => mb_substr($problem['solution_code'] ?? '', 0, 2000),
        'student_code' => mb_substr($code, 0, 4000),
        'simulator_output' => mb_substr($actualOutput, 0, 1500),
    ];
    $instruction = 'You are a strict but fair VB.NET code grader for an educational simulator. Your job is to check if the student code genuinely solves the task described in the problem description. Use the solution_code as a reference for what a correct answer looks like, but accept alternative valid solutions that achieve the same goal. CRITICAL RULES: (1) Reject submissions that bypass requirements by hardcoding literal output strings (e.g., Console.WriteLine("True") instead of Console.WriteLine(isReady)). Variables and calculations must actually be used. (2) Accept code that correctly solves the described task even if the output format differs slightly from expected_output. (3) Focus on whether the code demonstrates understanding of the VB.NET concept being taught. Return JSON only: {"correct":boolean,"feedback":"one short sentence explaining pass or fail"}. Never give a full solution.';

    $payload = [
        'model' => 'openai/gpt-oss-120b',
        'messages' => [
            ['role' => 'system', 'content' => $instruction],
            ['role' => 'user', 'content' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
        ],
        'response_format' => ['type' => 'json_object'],
        'temperature' => 0,
    ];

    $curl = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if (!is_string($response) || $status !== 200) {
        error_log('Groq grader request failed with HTTP ' . $status);
        return ['success' => false, 'message' => 'Groq request failed with HTTP ' . $status];
    }

    $decoded = json_decode($response, true);
    $content = $decoded['choices'][0]['message']['content'] ?? '';
    $grade = json_decode($content, true);

    if (!is_array($grade) || !array_key_exists('correct', $grade)) {
        error_log('Groq grader returned an invalid JSON response.');
        return ['success' => false, 'message' => 'Invalid JSON from Groq'];
    }

    $feedback = trim(strip_tags((string) ($grade['feedback'] ?? 'AI check completed.')));
    return [
        'success' => (bool) $grade['correct'],
        'message' => $feedback !== '' ? $feedback : ((bool) $grade['correct'] ? 'AI check passed.' : 'AI check did not pass.'),
    ];
}

/**
 * Secondary Fallback AI Grader using Gemini 2.5 Flash
 */
function gradeWithGeminiDirect(array $problem, string $code, string $actualOutput): array {
    $apiKey = geminiApiKey();
    if ($apiKey === '' || !function_exists('curl_init')) {
        return ['success' => false, 'message' => 'AI checker is not configured. Please contact your teacher.'];
    }

    $context = [
        'title' => $problem['title'] ?? '',
        'task' => $problem['description'] ?? '',
        'expected_output' => $problem['expected_output'] ?? '',
        'required_rules' => $problem['validation_rules'] ?? [],
        'solution_code' => mb_substr($problem['solution_code'] ?? '', 0, 2000),
        'student_code' => mb_substr($code, 0, 4000),
        'simulator_output' => mb_substr($actualOutput, 0, 1500),
    ];
    $instruction = 'You are a strict but fair VB.NET code grader for an educational simulator. Your job is to check if the student code genuinely solves the task described in the problem description. Use the solution_code as a reference for what a correct answer looks like, but accept alternative valid solutions that achieve the same goal. CRITICAL RULES: (1) Reject submissions that bypass requirements by hardcoding literal output strings (e.g., Console.WriteLine("True") instead of Console.WriteLine(isReady)). Variables and calculations must actually be used. (2) Accept code that correctly solves the described task even if the output format differs slightly from expected_output. (3) Focus on whether the code demonstrates understanding of the VB.NET concept being taught. Return JSON only: {"correct":boolean,"feedback":"one short sentence explaining pass or fail"}. Never give a full solution.';
    $payload = [
        'systemInstruction' => ['parts' => [['text' => $instruction]]],
        'contents' => [['role' => 'user', 'parts' => [['text' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]]]],
        'generationConfig' => [
            'temperature' => 0,
            'maxOutputTokens' => 1024,
            'responseMimeType' => 'application/json',
            'responseSchema' => [
                'type' => 'OBJECT',
                'properties' => [
                    'correct' => ['type' => 'BOOLEAN'],
                    'feedback' => ['type' => 'STRING'],
                ],
                'required' => ['correct', 'feedback'],
            ],
        ],
    ];

    $curl = curl_init('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . $apiKey],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if (!is_string($response) || $status < 200 || $status >= 300) {
        error_log('Gemini grader request failed with HTTP ' . $status);
        return ['success' => false, 'message' => 'AI checker is temporarily unavailable. Please try again.'];
    }

    $decoded = json_decode($response, true);
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $grade = json_decode($text, true);
    if (!is_array($grade) || !array_key_exists('correct', $grade)) {
        error_log('Gemini grader returned an invalid response.');
        return ['success' => false, 'message' => 'AI checker returned an invalid result. Please try again.'];
    }

    $feedback = trim(strip_tags((string) ($grade['feedback'] ?? 'AI check completed.')));
    return [
        'success' => (bool) $grade['correct'],
        'message' => $feedback !== '' ? $feedback : ((bool) $grade['correct'] ? 'AI check passed.' : 'AI check did not pass.'),
    ];
}

/**
 * Main AI Grading function called by the simulator.
 * Tries Groq API (with auto-retry), and automatically falls back to Gemini 3.6 Flash (with auto-retry).
 */
function gradeWithGemini(array $problem, string $code, string $actualOutput): array {
    // 1. Try Primary Grader: Groq API (Attempt 1)
    $groqResult = gradeWithGroq($problem, $code, $actualOutput);
    if (isset($groqResult['message']) && strpos($groqResult['message'], 'Groq') === false) {
        return $groqResult;
    }

    // Auto-retry Groq once after 500ms if first attempt had a network glitch
    usleep(500000);
    $groqRetry = gradeWithGroq($problem, $code, $actualOutput);
    if (isset($groqRetry['message']) && strpos($groqRetry['message'], 'Groq') === false) {
        return $groqRetry;
    }

    // 2. Fallback to Secondary Grader: Gemini 3.6 Flash (Attempt 1)
    $geminiResult = gradeWithGeminiDirect($problem, $code, $actualOutput);
    if ($geminiResult['success'] || strpos($geminiResult['message'], 'temporarily unavailable') === false) {
        return $geminiResult;
    }

    // Auto-retry Gemini once after 500ms if unavailable
    usleep(500000);
    return gradeWithGeminiDirect($problem, $code, $actualOutput);
}
