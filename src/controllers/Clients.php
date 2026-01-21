<?php

require_once __DIR__ . '/../models/Clients.php';

class ClientsController
{
    public function getClients()
    {
        // header('Content-Type: application/json; charset=utf-8');

        try {
            $clientsModel = new Clients();
            $clients = $clientsModel->getClients();

            $baseUrl = 'http://localhost:999/furninest/';
            foreach ($clients as &$client) {
                if (!empty($client['image'])) {
                    $client['image_url'] = $baseUrl . $client['image'];
                }
            }


            echo json_encode([
                'success' => true,
                'data' => $clients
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