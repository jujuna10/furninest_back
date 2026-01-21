<?php

require_once __DIR__ . '/../config/database.php';

class Clients{
    private $db;
    
    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getClients() {
        $stmt = $this->db->prepare("SELECT id, fullname, text, image, star FROM clients");
        
        $stmt->execute();
        
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}