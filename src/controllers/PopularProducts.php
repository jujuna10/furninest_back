<?php

require_once __DIR__ . '/../models/PopularProduct.php';

class PopularProducts
{
    public function popular()
    {
        // header('Content-Type: application/json; charset=utf-8');

        try {
            $productModel = new PopularProduct();
            $products = $productModel->getPopular();

            echo json_encode([
                'success' => true,
                'data' => $products
            ], JSON_UNESCAPED_UNICODE);

        } catch (Throwable $e) {
    http_response_code(500);
    
    echo json_encode([
        'success' => false,
        'message' => 'Internal server error',
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
    }
}
