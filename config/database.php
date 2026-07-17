<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'erc_management');

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
            // Connect to server first (in case DB needs to be created)
            $this->conn = new PDO($dsn, DB_USER, DB_PASS);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Check if database exists, create if not during setup
            $this->conn->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $this->conn->exec("USE `" . DB_NAME . "`");

            // Self-update database: add parent_email to students table if not exists
            try {
                $stmt = $this->conn->query("SHOW COLUMNS FROM students LIKE 'parent_email'");
                if (!$stmt->fetch()) {
                    $this->conn->exec("ALTER TABLE students ADD COLUMN parent_email VARCHAR(100) DEFAULT NULL AFTER parent_contact");
                }
            } catch (PDOException $e) {
                // Ignore errors if students table is not yet created during initial install
            }


        } catch (PDOException $e) {
            die("Database Connection Error: " . $e->getMessage());
        }
    }

    public static function getConnection() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance->conn;
    }
}
