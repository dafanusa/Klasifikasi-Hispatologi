<?php

return [
    'driver' => env('INFERENCE_DRIVER', 'browser'),
    'autostart' => env('INFERENCE_AUTOSTART', true),
    'python' => env('INFERENCE_PYTHON'),
    'url' => env('INFERENCE_URL', 'http://127.0.0.1:8001'),
    'timeout' => (int) env('INFERENCE_TIMEOUT', 45),
    'key' => env('INFERENCE_API_KEY'),
    'hf_token' => env('HF_TOKEN'),
];
