<?php
    namespace PechKompas;

    use PechKompas\Interfaces\iSaveable;

    class Membership implements iSaveable {
        public const FREE_CALLS_PER_YEAR = 3;
        public const YEAR_PRICE = 200.00;

        private int $userId = 0;

        public function getUserId(): int {
            return $this->userId;
        }

        public function setUserId(int $userId): self {
            if ($userId <= 0) {
                throw new \Exception("Onbekende klant.");
            }
            $this->userId = $userId;
            return $this;
        }

        // Een nieuw lidmaatschap van één jaar vanaf vandaag, voor €200 (YEAR_PRICE).
        // Start zelf geen transactie: zo kan dit deel uitmaken van een grotere transactie (zie User::createCustomer()).
        // Een bestaand lidmaatschap verlengen doe je met startOrRenew().
        public function save(): bool {
            $conn = Database::connect();
            $statement = $conn->prepare('INSERT INTO memberships (user_id, start_date, end_date, price)
                VALUES (:user_id, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), :price)');
            $statement->bindValue(':user_id', $this->userId, \PDO::PARAM_INT);
            $statement->bindValue(':price', self::YEAR_PRICE);
            return $statement->execute();
        }

        public static function startOrRenew(int $userId, string $expectedEnd): void {
            $conn = Database::connect();
            $conn->beginTransaction();
            try {
                $customer = $conn->prepare("SELECT id FROM users WHERE id = :id AND role = 'customer' FOR UPDATE");
                $customer->bindValue(':id', $userId, \PDO::PARAM_INT);
                $customer->execute();
                if (!$customer->fetchColumn()) {
                    throw new \DomainException('Deze klant bestaat niet.');
                }

                $latest = $conn->prepare('SELECT MAX(end_date) FROM memberships WHERE user_id = :id');
                $latest->bindValue(':id', $userId, \PDO::PARAM_INT);
                $latest->execute();
                $end = (string) $latest->fetchColumn();
                if ($end !== $expectedEnd) {
                    throw new \DomainException('Het lidmaatschap is intussen gewijzigd. Controleer de nieuwe einddatum.');
                }

                // Bewaar elk betaald jaar apart, ook als het pas later ingaat.
                $insert = $conn->prepare('INSERT INTO memberships (user_id, start_date, end_date, price)
                    SELECT :id, start_day, DATE_ADD(start_day, INTERVAL 1 YEAR), :price
                    FROM (SELECT GREATEST(CURDATE(), COALESCE(:end_date, CURDATE())) AS start_day) AS period_dates');
                $insert->bindValue(':id', $userId, \PDO::PARAM_INT);
                $insert->bindValue(':end_date', $end === '' ? null : $end);
                $insert->bindValue(':price', self::YEAR_PRICE);
                $insert->execute();
                $conn->commit();
            } catch (\Throwable $e) {
                $conn->rollBack();
                throw $e;
            }
        }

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
