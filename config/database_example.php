<?php

class Database
{
    
    private const HOST     = 'localhost';
    private const DB_NAME  = 'ashesimart';
    private const USERNAME = 'root';
    private const PASSWORD = '';

  
    private static $connection = null;

    
    public static function connect()
    {
        
        if (self::$connection !== null) {
            return self::$connection;
        }

        
        $dsn = 'mysql:host=' . self::HOST . ';dbname=' . self::DB_NAME . ';charset=utf8mb4';

        try {
            self::$connection = new PDO($dsn, self::USERNAME, self::PASSWORD);

            
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

            
            self::$connection->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $e) {
            
            error_log('Database connection failed: ' . $e->getMessage());
            die('Sorry, we could not connect to the database. Please try again later.');
        }

        return self::$connection;
    }
}
