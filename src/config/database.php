<?php


class Database {
    private static $connection = null;
    
    private const DB_HOST = 'localhost';      
    private const DB_NAME = 'furninest'; 
    private const DB_USER = 'root';         
    private const DB_PASS = '';              
    private const DB_CHARSET = 'utf8mb4';  
    

    public static function getConnection() {
        if (self::$connection === null) {
            try {
                self::$connection = new mysqli(
                    self::DB_HOST,
                    self::DB_USER,
                    self::DB_PASS,
                    self::DB_NAME
                );
                
                if (self::$connection->connect_error) {
                    throw new Exception(
                        'Database connection failed: ' . self::$connection->connect_error
                    );
                }
                
                if (!self::$connection->set_charset(self::DB_CHARSET)) {
                    throw new Exception(
                        'Error loading character set ' . self::DB_CHARSET . ': ' . 
                        self::$connection->error
                    );
                }
            } catch (Exception $e) {
                http_response_code(500);
                echo json_encode([
                    'success' => false,
                    'error' => 'Database connection error',
                    'message' => $e->getMessage()
                ]);
                exit;
            }
        }
        
        return self::$connection;
    }
    
    public static function closeConnection() {
        if (self::$connection !== null) {
            self::$connection->close();
            self::$connection = null;
        }
    }
}