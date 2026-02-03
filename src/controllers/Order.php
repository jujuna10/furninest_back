<?php
// OrderController.php
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/Users.php';

class OrdersController {

    public function createOrder() {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
            return;
        }

        $userName = $data['user'] ?? null;
        $products = $data['products'] ?? [];
        $total = $data['total'] ?? 0;

        if (!$userName || empty($products) || $total <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid order data']);
            return;
        }

        $userModel = new Users();
        $user = $userModel->getUserByName($userName);
        
        if (!$user) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }

        $userId = $user['id'];

        $order = new Order();
        $result = $order->createOrder($userId, $products, $total);

        if ($result['success']) {
            http_response_code(201);
            echo json_encode($result);
        } else {
            http_response_code(500);
            echo json_encode($result);
        }
    }
}