<?php

class Database
{
    private $host;
    private $port;
    private $database_name;
    private $username;
    private $password;

    public $connection;

    public function __construct()
    {
        // Connection settings come from environment variables (.env via docker-compose)
        $this->host = getenv('DB_HOST') ?: 'db';
        $this->port = getenv('DB_PORT') ?: '3306';
        $this->database_name = getenv('DB_NAME') ?: '';
        $this->username = getenv('DB_USER') ?: '';
        $this->password = getenv('DB_PASSWORD') ?: '';
    }

    public function connect()
    {
        $this->connection = null;

        if ($this->database_name === '' || $this->username === '') {
            error_log('Database configuration missing: set DB_NAME, DB_USER and DB_PASSWORD.');
            throw new RuntimeException('Database is not configured.');
        }

        try {
            $this->connection = new PDO(
                "mysql:host=" . $this->host .
                ";port=" . $this->port .
                ";dbname=" . $this->database_name .
                ";charset=utf8mb4",
                $this->username,
                $this->password
            );

            $this->connection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $this->connection->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

        } catch (PDOException $exception) {
            error_log("Database connection error: " . $exception->getMessage());
            throw new RuntimeException("Unable to connect to the database.");
        }

        return $this->connection;
    }
}
