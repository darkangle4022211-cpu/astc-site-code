<?php
require 'app/bootstrap.php';

$apiUrl = config('ai.apiUrl');
$apiKey = config('ai.apiKey');

echo "API URL: $apiUrl\n";
echo "API Key: $apiKey\n";
echo "Model: " . config('ai.model') . "\n";

$payload = [
    'model' => config('ai.model'),
    'messages' => [
        ['role' => 'user', 'content' => 'Who is the president of the United States?'],
    ],
    'temperature' => 0.4,
];

$ch = curl_init($apiUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
    CURLOPT_POSTFIELDS => json_encode($payload),
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => false,
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "Code: $code\n";
echo "Error: " . curl_error($ch) . "\n";
echo "Response: $res\n";
