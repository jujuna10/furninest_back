<?php

require_once __DIR__ . '/../models/Products.php';

class ProductsController {
    public function getAllProducts() {
        try {
            // $minPrice = $_GET['minPrice'] ?? null;
            // $maxPrice = $_GET['maxPrice'] ?? null;
            // $categories = !empty($_GET['categories']) ? explode(',', $_GET['categories']) : [];
            // $subcategories = !empty($_GET['subcategories']) ? explode(',', $_GET['subcategories']) : [];

            $minPrice = isset($_GET['minPrice']) && $_GET['minPrice'] !== '' ? (int)$_GET['minPrice'] : null;
            $maxPrice = isset($_GET['maxPrice']) && $_GET['maxPrice'] !== '' ? (int)$_GET['maxPrice'] : null;
            $categories = !empty($_GET['categories']) ? explode(',', $_GET['categories']) : [];
            $subcategories = !empty($_GET['subcategories']) ? explode(',', $_GET['subcategories']) : [];
            $search = isset($_GET['search']) && $_GET['search'] !== '' ? trim($_GET['search']): null;

    

            $productsModel = new Products();
            $products = $productsModel->getFilteredProducts($minPrice, $maxPrice, $categories, $subcategories, $search);

            $baseUrl = 'http://localhost:999/furninest/';
            foreach($products as &$product){
                if(!empty($product['image'])){
                    $product['image_url'] = $baseUrl . $product['image'];
                }
            }
            unset($product);

            echo json_encode([
                'success' => true,
                'data' => $products
            ]);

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
