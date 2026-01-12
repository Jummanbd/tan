<?php
class Database {
    private static $instance = null;
    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;
    private $charset = DB_CHARSET;
    private $pdo;

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function connect() {
        if ($this->pdo === null) {
            try {
                $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                ];
                
                $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
            } catch (PDOException $e) {
                // Log error instead of displaying
                error_log("Database connection failed: " . $e->getMessage());
                throw new Exception("Database connection failed. Please try again later.");
            }
        }
        return $this->pdo;
    }

    public function prepare($sql) {
        $pdo = $this->connect();
        if ($pdo) {
            return $pdo->prepare($sql);
        }
        return false;
    }

    public function lastInsertId() {
        $pdo = $this->connect();
        if ($pdo) {
            return $pdo->lastInsertId();
        }
        return false;
    }

    public function beginTransaction() {
        $pdo = $this->connect();
        if ($pdo) {
            return $pdo->beginTransaction();
        }
        return false;
    }

    public function commit() {
        $pdo = $this->connect();
        if ($pdo) {
            return $pdo->commit();
        }
        return false;
    }

    public function rollback() {
        $pdo = $this->connect();
        if ($pdo) {
            return $pdo->rollBack();
        }
        return false;
    }

    public function fetch($sql, $params = []) {
        $stmt = $this->prepare($sql);
        if ($stmt) {
            $stmt->execute($params);
            return $stmt->fetch();
        }
        return false;
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->prepare($sql);
        if ($stmt) {
            $stmt->execute($params);
            return $stmt->fetchAll();
        }
        return [];
    }

    public function query($sql, $params = []) {
        $stmt = $this->prepare($sql);
        if ($stmt) {
            $stmt->execute($params);
            return $stmt;
        }
        return false;
    }

    public function update($table, $data, $where, $params = []) {
        $setParts = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            $setParts[] = "$key = ?";
            $values[] = $value;
        }
        
        $setClause = implode(', ', $setParts);
        $sql = "UPDATE $table SET $setClause WHERE $where";
        
        $allParams = array_merge($values, $params);
        $stmt = $this->prepare($sql);
        
        if ($stmt) {
            $stmt->execute($allParams);
            return $stmt->rowCount();
        }
        return 0;
    }
}
?>