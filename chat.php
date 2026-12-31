<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

// --------------------------------------------------
// 1. Validate request
// --------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

// --------------------------------------------------
// 2. Get user message
// --------------------------------------------------

$message = trim($_POST['message'] ?? '');

if ($message === '') {
    exit('Message cannot be empty');
}

$requestId = bin2hex(random_bytes(8));
$logEntry = [
    'event' => 'user_request',
    'request_id' => $requestId,
];

error_log(json_encode($logEntry));

// --------------------------------------------------
// 3. Get API key
// --------------------------------------------------

$apiKey = getenv('GEMINI_API_KEY');

if (!$apiKey) {
    throw new RuntimeException('GEMINI_API_KEY is not configured');
}

// --------------------------------------------------
// 4. Gemini configuration
// --------------------------------------------------

$url = 'https://generativelanguage.googleapis.com/v1beta/interactions';

$model = 'gemini-3.5-flash-lite';


$toolRegistry = require __DIR__ . '/config/tools.php';

$tools = [];

foreach ($toolRegistry as $name => $tool) {
    $tools[] = [
        'type' => 'function',
        'name' => $name,
        'description' => $tool['description'],
        'parameters' => $tool['parameters'],
    ];
}


// --------------------------------------------------
// 5. Helper function for Gemini API requests
// --------------------------------------------------

function sendGeminiRequest(
    string $url,
    string $apiKey,
    array $payload
): array {

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        ),
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 90,
    ]);

    $maxRetries = 3;
    $retryDelays = [2, 4, 8];

    $response = false;
    $httpCode = 0;

    for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response !== false && $httpCode !== 503) {
            break;
        }

        if ($attempt < $maxRetries) {
            sleep($retryDelays[$attempt]);
        }
    }

    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        throw new RuntimeException(
            'Connection error: ' . $curlError
        );
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        throw new RuntimeException(
            'Gemini API error (' . $httpCode . '): ' . $response
        );
    }

    $data = json_decode($response, true);

    if (!is_array($data)) {
        throw new RuntimeException('Invalid JSON response from Gemini');
    }

    return $data;
}

// --------------------------------------------------
// 6. Send initial request
// --------------------------------------------------

try {

    $payload = [
        'model' => $model,
        'input' => $message,
        'tools' => $tools,
    ];

    $data = sendGeminiRequest(
        $url,
        $apiKey,
        $payload
    );

    // --------------------------------------------------
    // 7. Handle function calls
    // --------------------------------------------------

    $maxToolCalls = 5;
    $toolCallCount = 0;

    while (($data['status'] ?? '') === 'requires_action') {

        if (++$toolCallCount > $maxToolCalls) {
            throw new RuntimeException('Maximum tool calls exceeded');
        }

        $interactionId = $data['id'] ?? null;

        if (!$interactionId) {
            throw new RuntimeException('Missing interaction ID');
        }

        $functionCalls = [];

        foreach ($data['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') === 'function_call') {
                $functionCalls[] = $step;
            }
        }

        if (empty($functionCalls)) {
            throw new RuntimeException('No function calls found');
        }

        $functionResults = [];

        foreach ($functionCalls as $functionCall) {

            $functionName = $functionCall['name'] ?? '';
            $callId = $functionCall['id'] ?? '';

            if (!$callId) {
                throw new RuntimeException('Missing function call ID');
            }

            // Only execute registered tools
            $functionName = $functionCall['name'] ?? null;
            $arguments = $functionCall['arguments'] ?? [];

            if (
                !is_string($functionName) ||
                !isset($toolRegistry[$functionName])
            ) {
                throw new RuntimeException(
                    'Unknown tool requested by model.'
                );
            }

            if (!is_array($arguments)) {
                throw new RuntimeException(
                    'Tool arguments must be an array.'
                );
            }

            $handler = $toolRegistry[$functionName]['handler'];

            error_log(json_encode(['event' => 'tool_call',
                                    'request_id' => $requestId,
                                    'tool' => $functionName,
                                ]));

            try {
                $result = [
                    'success' => true,
                    'data' => $handler($arguments),
                ];
            } catch (InvalidArgumentException $e) {
                $result = [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_ARGUMENT',
                        'message' => $e->getMessage(),
                    ],
                ];
            }

            if (
                in_array($functionName, ['get_current_date', 'add_days_to_date'], true)
                && $result['success']
            ) {
                error_log(json_encode([
                    'event' => 'tool_result',
                    'request_id' => $requestId,
                    'tool' => $functionName,
                    'date' => $result['data']['date'],
                    'day' => $result['data']['day'],
                    'persian_date' => $result['data']['persian_date'],
                ]));
            }

            $functionResults[] = [
                'type' => 'function_result',
                'name' => $functionName,
                'call_id' => $callId,
                'result' => [
                    [
                        'type' => 'text',
                        'text' => json_encode(
                            $result,
                            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                        ),
                    ],
                ],
            ];
        }

        // --------------------------------------------------
        // 8. Send tool results back to Gemini
        // --------------------------------------------------

        $resultPayload = [
            'model' => $model,
            'previous_interaction_id' => $interactionId,
            'tools' => $tools,
            'input' => $functionResults,
        ];

        $data = sendGeminiRequest(
            $url,
            $apiKey,
            $resultPayload
        );
    }

    // --------------------------------------------------
    // 9. Extract final AI response
    // --------------------------------------------------

    $outputText = '';

    foreach ($data['steps'] ?? [] as $step) {

        if (
            ($step['type'] ?? '') === 'model_output' ||
            ($step['type'] ?? '') === 'text'
        ) {

            foreach ($step['content'] ?? [] as $content) {

                if (($content['type'] ?? '') === 'text') {
                    $outputText .= $content['text'] ?? '';
                }
            }

            // Some response formats may put text directly on the step
            if (isset($step['text']) && is_string($step['text'])) {
                $outputText .= $step['text'];
            }
        }
    }

    // Fallback for responses containing output_text
    if ($outputText === '' && isset($data['output_text'])) {
        $outputText = $data['output_text'];
    }

    if ($outputText === '') {
        throw new RuntimeException('No text returned from AI');
    }
} catch (Throwable $e) {

    http_response_code(500);

    echo 'Error: ' . htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        'UTF-8'
    );

    exit;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AI Response</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main class="chat-container">

        <header class="chat-header">
            <h1>My AI Assistant</h1>
            <p>Powered by Gemini</p>
        </header>

        <section class="chat-messages">

            <div class="message user">
                <?= htmlspecialchars(
                    $message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <div class="message assistant">
                <?= htmlspecialchars(
                    $outputText,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        </section>

        <a href="index.php">New message</a>

    </main>

</body>

</html>