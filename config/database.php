<?php
/**
 * Database Configuration for Simple Journal with Mood Tracker
 * 
 * This file contains database connection settings and provides
 * a PDO connection class for secure database operations.
 */

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'journal_cms');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Database connection class using PDO
 */
class Database {
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo;
    
    /**
     * Get database connection
     * @return PDO
     */
    public function getConnection() {
        $this->pdo = null;
        
        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];
            
            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            
        } catch(PDOException $e) {
            error_log("Database connection error: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
        
        return $this->pdo;
    }
    
    /**
     * Test database connection
     * @return bool
     */
    public function testConnection() {
        try {
            $pdo = $this->getConnection();
            $stmt = $pdo->query("SELECT 1");
            return $stmt !== false;
        } catch(Exception $e) {
            return false;
        }
    }
    
    /**
     * Execute a query and return results
     * @param string $query
     * @param array $params
     * @return array|bool
     */
    public function query($query, $params = []) {
        try {
            $pdo = $this->getConnection();
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            
            // Return results for SELECT queries
            if (stripos($query, 'SELECT') === 0) {
                return $stmt->fetchAll();
            }
            
            // Return affected rows for other queries
            return $stmt->rowCount();
            
        } catch(PDOException $e) {
            error_log("Query error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get last inserted ID
     * @return string
     */
    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }
    
    /**
     * Begin transaction
     */
    public function beginTransaction() {
        $this->pdo->beginTransaction();
    }
    
    /**
     * Commit transaction
     */
    public function commit() {
        $this->pdo->commit();
    }
    
    /**
     * Rollback transaction
     */
    public function rollback() {
        $this->pdo->rollback();
    }
}

/**
 * Get a database instance (singleton pattern)
 * @return Database
 */
function getDatabase() {
    static $database = null;
    if ($database === null) {
        $database = new Database();
    }
    return $database;
}

/**
 * Initialize database tables (run once during setup)
 * @return bool
 */
function initializeDatabase() {
    try {
        $db = getDatabase();
        
        // Read and execute schema file
        $schema = file_get_contents(__DIR__ . '/../sql/schema.sql');
        if ($schema === false) {
            throw new Exception("Could not read schema file");
        }
        
        // Split queries and execute them
        $queries = explode(';', $schema);
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $db->query($query);
            }
        }
        
        return true;
        
    } catch(Exception $e) {
        error_log("Database initialization error: " . $e->getMessage());
        return false;
    }
}

/**
 * Load sample data (for development/testing)
 * @return bool
 */
function loadSampleData() {
    try {
        $db = getDatabase();
        
        // Read and execute sample data file
        $sampleData = file_get_contents(__DIR__ . '/../sql/sample_data.sql');
        if ($sampleData === false) {
            throw new Exception("Could not read sample data file");
        }
        
        // Split queries and execute them
        $queries = explode(';', $sampleData);
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $db->query($query);
            }
        }
        
        return true;
        
    } catch(Exception $e) {
        error_log("Sample data loading error: " . $e->getMessage());
        return false;
    }
}
?>

