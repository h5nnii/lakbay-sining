<?php

// ============================================
// Database Configuration
// PDO Connection with Prepared Statements
// ============================================

require_once __DIR__ . '/constants.php';

// ============================================
// PDO Connection Class
// ============================================
class Database {
    private static $instance = null;
    private $connection;
    private $error;

    private function __construct() {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . (defined('DB_PORT') ? DB_PORT : '3306') . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $this->error = $e->getMessage();
            die('Database Connection Failed: ' . $this->error);
        }
    }

    // Singleton pattern
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Get connection
    public function getConnection() {
        return $this->connection;
    }

    // Prevent cloning
    public function __clone() {}
    
    // Prevent unserialization
    public function __wakeup() {}
}

// ============================================
// Get Database Instance
// ============================================
function getDB() {
    return Database::getInstance()->getConnection();
}
