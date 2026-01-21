<?php
require_once __DIR__ . '/../config/database.php';

class PopularProduct {
    private $db;
    
    public function __construct() {
        $this->db = Database::getConnection();
    }
    
    public function getPopular() {
        $stmt = $this->db->prepare("SELECT id, name, price,image FROM popular_product");
        
        $stmt->execute();
        
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
    

    
    
}