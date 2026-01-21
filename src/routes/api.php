<?php

// require_once __DIR__ . '/../controllers/PopularProducts.php';
// require_once __DIR__ . '/../controllers/Clients.php';

// // CORS headers
// header('Access-Control-Allow-Origin: *');
// header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
// header('Access-Control-Allow-Headers: Content-Type');
// header('Content-Type: application/json');

// $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
// $method = $_SERVER['REQUEST_METHOD'];

// // შეამოწმე რა URI მოდის
// // error_log("URI: " . $uri); // debugging-ისთვის

// // თუ URI შეიცავს popular-products-ს ან index.php-ს
// if ($method === 'GET' && (str_contains($uri, 'popular-products') || str_contains($uri, 'index.php'))) {
//     $controller = new PopularProducts();
//     $controller->popular();
//     exit;
// }

// if ($method === 'GET' && str_contains($uri, 'clients')) {
//     $controller = new Clients();
//     $controller->getClients();
//     exit;
// }

// http_response_code(404);
// echo json_encode([
//     'success' => false,
//     'message' => 'Route not found',
//     'uri' => $uri // debugging-ისთვის დაამატე ეს
// ]);