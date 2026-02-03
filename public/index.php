<?php
session_start();



ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
error_reporting(E_ALL);error_reporting(E_ALL);


header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../src/controllers/PopularProducts.php';
require_once __DIR__ . '/../src/controllers/Clients.php';
require_once __DIR__ . '/../src/controllers/Users.php'; 
require_once __DIR__ . '/../src/controllers/Products.php';
require_once __DIR__ . '/../src/controllers/Order.php';


$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET' && strpos($uri, 'popular-products') !== false) {
    $controller = new PopularProducts();
    $controller->popular();
    exit;
}

if ($method === 'GET' && strpos($uri, 'clients') !== false) {
    $controller = new ClientsController();
    $controller->getClients();
    exit;
}

if ($uri === '/furninest/public/users/login' && $method === 'POST') {
    $controller = new UsersController();
    $controller->loginUser();
    exit;
}

if ($uri === '/furninest/public/users' && $method === 'POST') {
    $controller = new UsersController();
    $controller->createUser();
    exit;
}

if ($uri === '/furninest/public/users/profile' && $method === 'GET') {
    $controller = new UsersController();
    $controller->UserProfile();
    exit;
}


if ($uri === '/furninest/public/users/check-session' && $method === 'GET') {
    header('Content-Type: application/json');

    $controller = new UsersController();
    
    if (isset($_SESSION['user_id'])) {
        $user = $controller->getUserById($_SESSION['user_id']);
        echo json_encode([
            'authenticated' => true,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'lastname' => $user['lastname'],
                'email' => $user['email']
            ]
        ]);
    } else {
        echo json_encode([
            'authenticated' => false
        ]);
    }
    exit;
}

if ($uri === '/furninest/public/productsList' && $method === 'GET') {
    $controller = new ProductsController();
    $controller->getAllProducts();
    exit;
}

if ($uri === '/furninest/public/order' && $method === 'POST') {
    $controller = new OrdersController();
    $controller->createOrder();
    exit;
}

if ($uri === '/furninest/public/users/update-info' && $method === 'PUT') {
    $data = json_decode(file_get_contents("php://input"), true);

    $controller = new UsersController();
    $controller->updateUserInfo($data);
    exit;
}

if ($method === 'GET' && preg_match('#^/furninest/public/users/order/(\d+)$#', $uri, $matches)) {
    $controller = new UsersController();
    $controller->ordersList($matches[1]);
    exit;
}



http_response_code(404);
echo json_encode([
    'success' => false,
    'message' => 'Route not found',
    'uri' => $uri
]);