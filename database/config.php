<?php

define('DB_HOST', 'localhost');
define('DB_SOCKET','/home/student/iee/2021/iee2021156/mysql/run/mysql.sock');
define('DB_PORT', '3306');
define('DB_NAME', 'plakoto');
define('DB_USER', 'iee2021156');
define('DB_PASS', 'Three2won&');

function getDB() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:unix_socket=" . DB_SOCKET . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

function initDatabase() {
    try {
        $pdo = getDB();
        
        $stmt = $pdo->query("SHOW TABLES LIKE 'players'");
        if ($stmt->rowCount() === 0) {
            $schemaFile = __DIR__ . '/schema.sql';
            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                $statements = explode(';', $sql);
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement) && strpos($statement, '--') !== 0) {
                        $pdo->exec($statement);
                    }
                }
            }
        }
    } catch (Exception $e) {
        throw new Exception("Database initialization failed: " . $e->getMessage());
    }
}
///home/student/iee/2021/iee2021156/mysql/run/mysql.sock