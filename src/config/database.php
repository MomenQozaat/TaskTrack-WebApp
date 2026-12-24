<?php

class Database
{
    private $host = "db";
    private $database_name = "tasktrack_db";
    private $username = "root";
    private $password = "rootpassword";

    public $connection;

    public function connect()
    {
        $this->connection = null;

        try {
            $this->connection = new PDO(
                "mysql:host=" . $this->host .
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