<?php



require_once __DIR__ . '../../../vendor/autoload.php'; 
require_once __DIR__ . '/../config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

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

         $mail = new PHPMailer(true);

        try {
            // SMTP Settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['MAIL_USERNAME'];
            $mail->Password = $_ENV['MAIL_PASSWORD'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';

            // Sender & Recipient
            $mail->setFrom($_ENV['MAIL_USERNAME'], 'FurniNest');
            $mail->addAddress($email, "$name $lastname");

            // Email Content
            $mail->isHTML(true);
            $mail->Subject = 'მოგესალმებით FurniNest-ში!';
            $mail->Body = "
                <h2>გამარჯობა $name!</h2>
                <p>მადლობა რეგისტრაციისთვის FurniNest-ზე.</p>
                <p>თქვენი ანგარიში წარმატებით შეიქმნა.</p>
                <p>იმედი გვაქვს ისიამოვნებთ ჩვენი სერვისით!</p>
            ";
            $mail->AltBody = "გამარჯობა $name! მადლობა რეგისტრაციისთვის FurniNest-ზე.";

            $mail->send();
            error_log("Email sent successfully to: $email");
        } catch (Exception $e) {
            error_log("Email error: " . $mail->ErrorInfo);
        }

        return $this->db->insert_id;
    }

    public function updateField($id, $field, $value) {
        $allowedFields = ['name', 'lastname', 'email'];
        if (!in_array($field, $allowedFields)) {
            return false;
        }

        $sql = "UPDATE users SET $field = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("si", $value, $id);
        return $stmt->execute();
    }

    public function ChangePassword($id, $oldPassword, $newPassword){
        $stmt = $this->db->prepare('select password from users where id = ?');
        $stmt->bind_param('i',$id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();


        if(!$user){
            return ['success' => false, 'message' => 'User not found'];
        }

        if(!password_verify($oldPassword, $user['password'])){
            return ['success' => false, 'message' => 'Old password is incorrect'];
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        $updateStmt = $this->db->prepare('update users set password = ? where id = ?');
        $updateStmt->bind_param("si", $hashedPassword, $id);
        $updateStmt->execute();
        return ['success' => true, 'message' => 'Password changed successfully'];
    }


    // public function login($email, $password){
    //     $stmt = $this->db->prepare("SELECT id, name, lastname, email, password FROM users WHERE email = ?");
    //     $stmt->bind_param("s", $email);
    //     $stmt->execute();
    //     $result = $stmt->get_result();

    //     if($user = $result->fetch_assoc()){
    //         if(password_verify($password, $user['password'])){
    //             return $user;
    //         }
    //     }
    //     return false;
    // }

    public function login($email, $password){
        $stmt = $this->db->prepare("SELECT id, name, lastname, email, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if (!$user) {
            error_log("User not found: " . $email);
            return false;
        }

        error_log("Attempting login for: " . $email);
        error_log("Password from DB: " . substr($user['password'], 0, 20));
        error_log("Verify result: " . (password_verify($password, $user['password']) ? 'true' : 'false'));

        if (!password_verify($password, $user['password'])) {
            return false;
        }

        return $user;
    }


    public function getUserById($id) {
        $stmt = $this->db->prepare("SELECT id, name, lastname, email FROM users WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function getUserByName($name) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE name = ? LIMIT 1");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // public function getOrdersbyId($userId){
    //     $stmt = $this->db->prepare("select id from orders where user_id = ?");
    //     $stmt->bind_param('i',$userId);
    //     $stmt->execute();
    //     $result = $stmt->get_result();

    //     foreach($result->fetch_all(MYSQLI_ASSOC) as $order){
    //         $stmtOrder = $this->db->prepare('select * from order_items where order_id = ?');
    //         $stmtOrder->bind_param('i',$order['id']);
    //         $stmtOrder->execute();
    //         $itemsResult = $stmtOrder->get_result();
    //         $order['items'] = $itemsResult->fetch_all(MYSQLI_ASSOC);
    //         $orders[] = $order;
    //     }
    //     return $orders;
    // }


    public function getOrdersById($userId) {
        $sql = "
            SELECT 
                o.id AS order_id,
                o.create_date,
                o.status,
                oi.id AS item_id,
                oi.product_id,
                oi.quantity,
                oi.price AS item_price,
                p.name AS product_name,
                p.category,
                p.image,
                p.description,
                p.subcategory
            FROM orders o
            LEFT JOIN order_items oi ON oi.order_id = o.id
            LEFT JOIN products p ON p.id = oi.product_id
            WHERE o.user_id = ?
            ORDER BY o.id DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        $orders = [];

        while ($row = $result->fetch_assoc()) {
            $orderId = $row['order_id'];

            if (!isset($orders[$orderId])) {
                $orders[$orderId] = [
                    'id' => $orderId,
                    'created_at' => $row['create_date'],
                    'status' => $row['status'],
                    'items' => []
                ];
            }

            if ($row['item_id'] !== null) {
                $orders[$orderId]['items'][] = [
                    'id' => $row['item_id'],
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'price' => $row['item_price'],
                    'product' => [
                        'name' => $row['product_name'],
                        'category' => $row['category'],
                        'image' => $row['image'],
                        'description' => $row['description'],
                        'subcategory' => $row['subcategory']
                    ]
                ];
            }
        }

        return array_values($orders);
    }

}