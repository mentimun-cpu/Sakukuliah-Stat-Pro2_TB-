<?php

return [
    'provider' => env('AI_PROVIDER', 'ollama'),

    'ollama' => [
        'url' => rtrim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/'),
        'model' => env('OLLAMA_MODEL', 'llama3.2:3b'),
        'fallback_model' => env('OLLAMA_FALLBACK_MODEL', 'llama3.2:1b'),
        'timeout' => (int) env('OLLAMA_TIMEOUT', 90),
    ],
];