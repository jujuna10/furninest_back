<?php

require_once __DIR__ . '/../models/Users.php';

class UsersController
{
    public function __construct()
    {
        // ყოველთვის დააყენე JSON header
        header('Content-Type: application/json; charset=utf-8');
    }


    public function createUser()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            // ვალიდაციები ამოიღე, React მხარესა აქვს
            $usersModel = new Users();
            $userId = $usersModel->CreateUser(
                $input['name'] ?? '',
                $input['lastname'] ?? '',
                $input['email'] ?? '',
                $input['password'] ?? ''
            );

            if (!$userId) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'message' => 'User not created'
                ]);
                return;
            }

            // session_regenerate_id(true);

            // $_SESSION['user'] = [
            //     'id' => $userId,
            //     'name' => $input['name'],
            //     'lastname' => $input['lastname'],
            //     'email' => $input['email']
            // ];


            echo json_encode([
                'success' => true,
                'user_id' => $userId
            ]);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Internal server error'
            ]);
        }
    }

    public function loginUser(){
        try {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }


            $input = json_decode(file_get_contents('php://input'), true);
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';

            $usersModel = new Users();
            $user = $usersModel->login($email, $password);

            if (!$user) {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Invalid email or password'
                ]);
                return;
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'lastname' => $user['lastname'],
                    'email' => $user['email']
                ]
            ]);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Internal server error'
            ]);
        }
    }


    public function UserProfile(){
        try{
            session_start();

            if (!isset($_SESSION['user_id'])) {
                http_response_code(401);
                echo json_encode(['error' => 'unauthorized']);
                return;
            }

            
            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => $_SESSION['user_id'],
                    'name' => $_SESSION['name']
                ]
            ]);

        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Internal server error'
            ]);
        }
    }


    public function getUserById($id) {
        $usersModel = new Users();
        return $usersModel->getUserById($id);
    }

    // public function ChangeUserName($id, $name) {
    //     $usersModel = new Users();
    //     return $usersModel->ChangeName($id, $name);
    // }

    public function updateUserInfo($data) {
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $id = $_SESSION['user_id'];

        $field = array_key_first($data);
        $value = $data[$field];

        $allowedFields = ['name', 'lastname', 'email'];
        if (!in_array($field, $allowedFields)) {
            echo json_encode(['success' => false, 'message' => 'Invalid field']);
            return;
        }

        $usersModel = new Users();
        $success = $usersModel->updateField($id, $field, $value);

        echo json_encode(['success' => $success]);
    }

    public function changePassword(){
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $userId = $_SESSION['user_id'];
        $oldPassword = $data['oldPassword'] ?? '';
        $newPassword = $data['newPassword'] ?? '';

        $usersModel = new Users();
        $result = $usersModel->ChangePassword($userId, $oldPassword, $newPassword);

        echo json_encode($result);
    }

    public function ordersList($userId){
        header('Content-Type: application/json');
        
        $usersModel = new Users();
        $orders = $usersModel->getOrdersById($userId);  // შენამოწმე: getOrdersbyId თუ getOrdersById
        
        if ($orders) {
            echo json_encode([
                'success' => true,
                'data' => $orders
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'No orders found'
            ]);
        }
    }
}