<?php
    namespace PechKompas;

    class Vehicle {
        public static function getByUser(int $userId): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT * FROM vehicles WHERE user_id = :user_id ORDER BY brand, model');
            $statement->bindValue(':user_id', $userId);
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        public static function belongsToUser(int $vehicleId, int $userId): bool {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT id FROM vehicles WHERE id = :id AND user_id = :user_id');
            $statement->bindValue(':id', $vehicleId);
            $statement->bindValue(':user_id', $userId);
            $statement->execute();
            return (bool) $statement->fetch();
        }
    }
