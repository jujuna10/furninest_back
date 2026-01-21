<?php

require_once __DIR__ . '/../config/database.php';

class Products {
    private $db;
    public function __construct() {
        $this->db = Database::getConnection();
    }

    public function getFilteredProducts($minPrice, $maxPrice, $categories, $subcategories, $search) {
        $sql = "SELECT * FROM products WHERE 1=1";
        $params = [];
        $types = '';

        if ($minPrice !== null) {
            $sql .= " AND price >= ?";
            $params[] = $minPrice;
            $types .= 'i';
        }

        if ($maxPrice !== null) {
            $sql .= " AND price <= ?";
            $params[] = $maxPrice;
            $types .= 'i';
        }

        if (!empty($categories)) {
            $placeholders = implode(',', array_fill(0, count($categories), '?'));
            $sql .= " AND category IN ($placeholders)";
            $params = array_merge($params, $categories);
            $types .= str_repeat('s', count($categories));
        }

        if (!empty($subcategories)) {
            $placeholders = implode(',', array_fill(0, count($subcategories), '?'));
            $sql .= " AND subcategory IN ($placeholders)";
            $params = array_merge($params, $subcategories);
            $types .= str_repeat('s', count($subcategories));
        }

        if(!empty($search)){
            $sql .= " AND (name LIKE ? OR (description IS NOT NULL AND description LIKE ?))";            
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $types .= 'ss';
        }

        $sql .= " LIMIT 20";


        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new Exception($this->db->error);
        }

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }


        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

}
