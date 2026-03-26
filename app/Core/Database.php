<?php



class Database {
    private static ?Database $instance = null;
    private \PDO $pdo;
// Singleton pattern to ensure only one database connection is created
    private function __construct(array $config)
    {  // Load database configuration from the provided config array
        $host = $config['db']['host'];
        $db   = $config['db']['name'];
        $user = $config['db']['user'];
        $pass = $config['db']['pass'];
        $charset = $config['db']['charset'] ?? 'utf8mb4';

        // Data Source Name (DSN) for PDO connection
        $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
// PDO options for better error handling and security
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
// Attempt to create a new PDO connection and handle any connection errors gracefully
        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage());
        }
    }
// Public method to get the singleton instance of the Database class, ensuring only one connection is used throughout the application
    public static function getInstance(array $config): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database($config);
        }
        return self::$instance;
    }
// Public method to retrieve the PDO connection for executing database queries
    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}

?>