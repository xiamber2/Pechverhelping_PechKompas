<?php
    namespace PechKompas;

    class Database {
        private static ?\PDO $conn = null;

        public static function connect(): \PDO {
            if (self::$conn === null) {
                $configFile = __DIR__ . '/../../config.php';
                if (!file_exists($configFile)) {
                    throw new \Exception('config.php ontbreekt. Kopieer config.example.php naar config.php.');
                }
                $config = require $configFile;

                self::$conn = new \PDO(
                    'mysql:host=' . $config['host'] . ';dbname=' . $config['dbname'] . ';charset=utf8mb4',
                    $config['user'],
                    $config['password'],
                    [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
                );
            }
            return self::$conn;
        }
    }
