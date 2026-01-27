<?php

// Устанавливаем CORS заголовки напрямую из PHP (только один раз)
// Используем конкретный источник и разрешаем credentials
header('Access-Control-Allow-Origin: http://localhost:9010');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN, X-XSRF-TOKEN, Accept');
header('Access-Control-Expose-Headers: Content-Length, Content-Range, Authorization');

// Обрабатываем OPTIONS запросы
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit();
}

// Для GET и POST запросов возвращаем JSON
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'CORS test successful',
    'method' => $_SERVER['REQUEST_METHOD'],
    'timestamp' => date('Y-m-d H:i:s'),
    'headers' => getallheaders(),
]); 