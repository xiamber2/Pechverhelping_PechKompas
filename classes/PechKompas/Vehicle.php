<?php
    namespace PechKompas;

    use PechKompas\Interfaces\iSaveable;
    use PechKompas\Traits\ValidatesText;

    class Vehicle implements iSaveable {
        use ValidatesText;

        private int $userId = 0;
        private string $brand = "";
        private string $model = "";
        private string $licensePlate = "";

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

        public function getBrand(): string {
            return $this->brand;
        }

        public function setBrand(string $brand): self {
            $this->brand = $this->cleanText($brand, "het merk", 100);
            return $this;
        }

        public function getModel(): string {
            return $this->model;
        }

        public function setModel(string $model): self {
            $this->model = $this->cleanText($model, "het model", 100);
            return $this;
        }

        public function getLicensePlate(): string {
            return $this->licensePlate;
        }

        // We bewaren nummerplaten altijd in hoofdletters, bv. 1-ABC-123.
        public function setLicensePlate(string $licensePlate): self {
            $licensePlate = strtoupper($this->cleanText($licensePlate, "de nummerplaat", 20));
            if (!preg_match('/^(?:[0-9]-[A-Z]{3}-[0-9]{3}|[A-Z]{3}-[0-9]{3})$/', $licensePlate)) {
                throw new \Exception("Vul een geldige nummerplaat in, bv. 1-ABC-123.");
            }
            $this->licensePlate = $licensePlate;
            return $this;
        }

        // Start zelf geen transactie: zo kan dit deel uitmaken van een grotere transactie (zie User::createCustomer()).
        public function save(): bool {
            $conn = Database::connect();
            $statement = $conn->prepare('INSERT INTO vehicles (user_id, brand, model, license_plate) VALUES (:user_id, :brand, :model, :license_plate)');
            $statement->bindValue(':user_id', $this->userId, \PDO::PARAM_INT);
            $statement->bindValue(':brand', $this->brand);
            $statement->bindValue(':model', $this->model);
            $statement->bindValue(':license_plate', $this->licensePlate);
            return $statement->execute();
        }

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

        // Verwijder alleen een voertuig van deze klant.
        public static function delete(int $vehicleId, int $userId): void {
            $conn = Database::connect();
            $statement = $conn->prepare('DELETE FROM vehicles WHERE id = :id AND user_id = :user_id');
            $statement->bindValue(':id', $vehicleId, \PDO::PARAM_INT);
            $statement->bindValue(':user_id', $userId, \PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() === 0) {
                throw new \Exception("Dit voertuig bestaat niet of is niet van jou.");
            }
        }
    }
