<?php
session_start();
ლო

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost:3000');
header('Access-Control-Allow-Credentials: true');

require_once __DIR__ . '/../src/controllers/Users.php';

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    $usersController = new UsersController();
    $user = $usersController->getUserById($userId); // ფაილი უნდა ბრუნავდეს user array–ს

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