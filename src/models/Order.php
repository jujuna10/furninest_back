<?php

require_once __DIR__ . '../../../vendor/autoload.php'; 
require_once __DIR__ . '/../config/database.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
$dotenv->load();

class Order {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    function createOrder($userId, $products, $total) {
        try {
            $this->db->autocommit(false);
            $this->db->begin_transaction();

            $stmt = $this->db->prepare("INSERT INTO orders (user_id, total_price, create_date) VALUES (?, ?, NOW())");
            $stmt->bind_param("id", $userId, $total);
            
            if (!$stmt->execute()) {
                throw new Exception("Failed to create order: " . $stmt->error);
            }

            $orderId = $stmt->insert_id;
            $stmt->close();

            // პროდუქტების დეტალების შენახვა მეილისთვის
            $productsWithNames = [];

            foreach ($products as $item) {
                // პროდუქტის სახელის მიღება
                $stmtProduct = $this->db->prepare('SELECT name FROM products WHERE id = ?');
                $stmtProduct->bind_param('i', $item['product_id']);
                $stmtProduct->execute();
                $productResult = $stmtProduct->get_result();
                $product = $productResult->fetch_assoc();
                $stmtProduct->close();

                // დავამატოთ სახელი მასივში
                $item['product_name'] = $product['name'] ?? 'Unknown Product';
                $productsWithNames[] = $item;

                // order item-ის ჩასმა
                $stmtItem = $this->db->prepare('INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)');
                $stmtItem->bind_param('iiid', $orderId, $item['product_id'], $item['quantity'], $item['price']);
                
                if (!$stmtItem->execute()) {
                    throw new Exception("Failed to add order item: " . $stmtItem->error);
                }
                $stmtItem->close();

                // stock-ის განახლება
                $stmtStock = $this->db->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ?');
                $stmtStock->bind_param('ii', $item['quantity'], $item['product_id']);
                
                if (!$stmtStock->execute()) {
                    throw new Exception("Failed to update stock: " . $stmtStock->error);
                }
                $stmtStock->close();
            }

            $this->db->commit();
            $this->db->autocommit(true);

            // მომხმარებლის email-ის მიღება
            $stmtUserGmail = $this->db->prepare("SELECT email FROM users WHERE id = ?");
            $stmtUserGmail->bind_param("i", $userId);
            $stmtUserGmail->execute();
            $userResult = $stmtUserGmail->get_result();
            $user = $userResult->fetch_assoc();
            $stmtUserGmail->close();

            if (!$user) {
                throw new Exception("User not found");
            }

            // მეილის გაგზავნა პროდუქტების სახელებით
            $this->sendOrderEmail($user['email'], $orderId, $productsWithNames, $total);

            return ['success' => true, 'order_id' => $orderId, 'message' => 'Order created successfully'];

        } catch (Exception $e) {
            if ($this->db->connect_errno === 0) {
                $this->db->rollback();
                $this->db->autocommit(true);
            }

            error_log("Order creation error: " . $e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function sendOrderEmail($email, $orderId, $products, $total) {
        try {
            $productsHtml = '';
            foreach ($products as $item) {
                $productName = htmlspecialchars($item['product_name']);
                $quantity = htmlspecialchars($item['quantity']);
                $price = number_format($item['price'], 2);
                
                $productsHtml .= "
                    <tr>
                        <td style='padding:8px; border:1px solid #ddd;'>{$productName}</td>
                        <td style='padding:8px; border:1px solid #ddd; text-align:center;'>{$quantity}</td>
                        <td style='padding:8px; border:1px solid #ddd; text-align:right;'>₾{$price}</td>
                    </tr>
                ";
            }

            $totalFormatted = number_format($total, 2);

            $emailBody = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; }
                    .header { background-color: #4CAF50; color: white; padding: 20px; text-align: center; }
                    .content { padding: 20px; background-color: #f9f9f9; }
                    .order-box { background-color: white; padding: 20px; border-radius: 8px; margin: 20px 0; }
                    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                    th { background-color: #f2f2f2; font-weight: bold; }
                    .total-row { background-color: #e8f5e9; font-weight: bold; }
                </style>
            </head>
            <body>
                <div class='header'>
                    <h2>FurniNest - order </h2>
                </div>
                <div class='content'>
                    <div class='order-box'>
                        <p>Hello</p>
                        <p>Your order has been successfully placed! 🎉</p>
                        <p><strong>Order Number:</strong> <span style='color: #4CAF50;'>#{$orderId}</span></p>
                        
                        <h3>Ordered Products:</h3>
                        <table border='1'>
                            <thead>
                                <tr>
                                    <th style='padding:10px; text-align:left;'>Product</th>
                                    <th style='padding:10px; text-align:center;'>Quantity</th>
                                    <th style='padding:10px; text-align:right;'>Price</th>
                                </tr>
                            </thead>
                            <tbody>
                                {$productsHtml}
                            </tbody>
                            <tfoot>
                                <tr class='total-row'>
                                    <td colspan='2' style='padding:10px; text-align:right;'><strong>Total:</strong></td>
                                    <td style='padding:10px; text-align:right;'><strong>₾{$totalFormatted}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                        
                        <p style='margin-top: 20px;'>Thank you for choosing FurniNest! 💚</p>
                        <p style='color: #666; font-size: 12px;'>If you have any questions, feel free to contact us anytime.</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['MAIL_USERNAME'];
            $mail->Password = $_ENV['MAIL_PASSWORD'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';

            $mail->setFrom($_ENV['MAIL_USERNAME'], 'FurniNest');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = '✅ Your order has been placed - FurniNest';
            $mail->Body = $emailBody;
            $mail->AltBody = "Order number: #{$orderId}. Total: ₾{$totalFormatted}. Thank you for your order!";
            
            $mail->send();
            error_log("Email sent successfully to: " . $email);
            
        } catch (Exception $e) {
            error_log("Email sending failed: " . $e->getMessage());
            // არ ვაგდებთ exception-ს - მეილის წარუმატებლობა არ უნდა გააფუჭოს შეკვეთა
        }
    }
}