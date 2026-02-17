<?php
// config/database.php
class Database {
    private $host = "localhost";
    private $db_name = "district_church_management";
    private $username = "root";
    private $password = "";
    private $conn;
    private $charset = "utf8mb4";
    
    public function getConnection() {
        if ($this->conn === null) {
            try {
                // First connect without database to create it if needed
                $this->conn = new PDO(
                    "mysql:host=" . $this->host . ";charset=" . $this->charset,
                    $this->username,
                    $this->password,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $this->charset . " COLLATE " . $this->charset . "_unicode_ci"
                    ]
                );
                
                // Create database if it doesn't exist
                $this->conn->exec("CREATE DATABASE IF NOT EXISTS `" . $this->db_name . "` 
                                   CHARACTER SET " . $this->charset . " 
                                   COLLATE " . $this->charset . "_unicode_ci");
                
                // Select the database
                $this->conn->exec("USE `" . $this->db_name . "`");
                
                // Verify database is selected
                $this->conn->exec("SELECT 1");
                
            } catch(PDOException $e) {
                error_log("Connection Error: " . $e->getMessage());
                die(json_encode([
                    'success' => false,
                    'message' => 'Database connection failed: ' . $e->getMessage()
                ]));
            }
        }
        
        return $this->conn;
    }
    
    public function testConnection() {
        try {
            $this->getConnection();
            return true;
        } catch(Exception $e) {
            return false;
        }
    }
    
    public function tableExists($table) {
        try {
            $conn = $this->getConnection();
            $stmt = $conn->prepare("SHOW TABLES LIKE :table");
            $stmt->execute([':table' => $table]);
            return $stmt->rowCount() > 0;
        } catch(Exception $e) {
            return false;
        }
    }
}
?>