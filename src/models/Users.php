<?php

require_once __DIR__ . '/../config/database.php';

class Users {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }


    public function CreateUser($name, $lastname, $email, $password) {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $this->db->prepare( "INSERT INTO users (name, lastname, email, password) VALUES (?, ?, ?, ?)");

        $stmt->bind_param("ssss", $name, $lastname, $email, $hashedPassword
        );

        if (!$stmt->execute()) {
            return false;
        }

        return $this->db->insert_id;
    }

    public function login($email, $password){
        $stmt = $this->db->prepare("SELECT id, name, lastname, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if($user = $result->fetch_assoc()){
            if(password_verify($password, $user['password'])){
                return $user;
            }
        }
        return false;
    }

    public function getUserById($id) {
        $stmt = $this->db->prepare("SELECT id, name, lastname, email FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }
}