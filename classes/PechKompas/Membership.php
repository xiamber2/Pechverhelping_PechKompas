<?php
    namespace PechKompas;

    class Membership {
        public const FREE_CALLS_PER_YEAR = 3;

        // Het lidmaatschap dat vandaag geldig is, of null als de klant geen geldig lidmaatschap heeft.
        public static function getActive(int $userId): ?array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT * FROM memberships WHERE user_id = :user_id AND CURDATE() BETWEEN start_date AND end_date ORDER BY end_date DESC LIMIT 1');
            $statement->bindValue(':user_id', $userId);
            $statement->execute();
            $membership = $statement->fetch(\PDO::FETCH_ASSOC);
            return $membership ?: null;
        }
    }
