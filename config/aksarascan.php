<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Aplikasi AksaraScan
    |--------------------------------------------------------------------------
    | Terhubung ke backend Computer Vision Python Flask (OpenCV + TensorFlow/Keras).
    */

    'app_title' => 'AksaraScan',
    'app_subtitle' => 'Sistem Pengenalan dan Pembelajaran Aksara Lampung Berbasis Computer Vision',
    'tagline' => 'Kenali Aksara, Lestarikan Budaya.',

    'flask_api_url' => env('AKSARA_FLASK_API_URL', 'http://127.0.0.1:5000/api/predict'),
    'flask_health_url' => env('AKSARA_FLASK_HEALTH_URL', 'http://127.0.0.1:5000/api/health'),
    'api_timeout_ms' => (int) env('AKSARA_API_TIMEOUT_MS', 20000),
];
