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
            $userId = $usersModel->createUser(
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


            // session_start();
            $_SESSION['user_id'] = $user['id'];
            echo json_encode([
                'success' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'lastname' => $user['lastname'],
                    'email' => $user['email'],
                    'session_id' => session_id()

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
                echo json_encode(['error' => 'unauthorized']);
                exit;
            }

            $userId = $_SESSION['user_id'];
            $userName = $_SESSION['user_name'];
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

}
