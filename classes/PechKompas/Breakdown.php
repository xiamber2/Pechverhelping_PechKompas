<?php
    namespace PechKompas;

    use PechKompas\Interfaces\iSaveable;
    use PechKompas\Traits\ValidatesText;

    // Een pechoproep (= dossier).
    class Breakdown implements iSaveable {
        use ValidatesText;

        public const COMPANY_COST = 100.00; // wat elke afgehandelde oproep ons kost
        public const EXTRA_FEE = 80.00;     // wat de klant betaalt vanaf de 4de oproep

        private int $customerId = 0;
        private ?int $vehicleId = null;
        private string $location = "";
        private string $description = "";
        private ?float $latitude = null;
        private ?float $longitude = null;

        public function getCustomerId(): int {
            return $this->customerId;
        }

        public function setCustomerId(int $customerId): self {
            if ($customerId <= 0) {
                throw new \Exception("Onbekende klant.");
            }
            $this->customerId = $customerId;
            return $this;
        }

        public function getVehicleId(): ?int {
            return $this->vehicleId;
        }

        // Zet eerst de klant: we controleren dat het voertuig van deze klant is.
        public function setVehicleId(?int $vehicleId): self {
            if ($vehicleId !== null && !Vehicle::belongsToUser($vehicleId, $this->customerId)) {
                throw new \Exception("Kies een van je eigen voertuigen.");
            }
            $this->vehicleId = $vehicleId;
            return $this;
        }

        public function getLocation(): string {
            return $this->location;
        }

        public function setLocation(string $location): self {
            $this->location = $this->cleanText($location, "je locatie", 255);
            return $this;
        }

        public function getDescription(): string {
            return $this->description;
        }

        public function setDescription(string $description): self {
            $this->description = $this->cleanText($description, "de omschrijving", 1000, false);
            return $this;
        }

        public function setCoordinates(string $latitude, string $longitude): self {
            if ($latitude === '' && $longitude === '') {
                $this->latitude = null;
                $this->longitude = null;
                return $this;
            }
            if (!is_numeric($latitude) || !is_numeric($longitude) || abs($latitude) > 90 || abs($longitude) > 180) {
                throw new \Exception("Je GPS-locatie is ongeldig. Probeer opnieuw of typ je locatie.");
            }
            $this->latitude = (float) $latitude;
            $this->longitude = (float) $longitude;
            return $this;
        }

        public function save(): bool {
            $membership = Membership::getActive($this->customerId);
            if ($membership === null) {
                throw new \Exception("Je hebt geen geldig lidmaatschap. Neem contact op met PechKompas.");
            }
            if (self::hasRunningCall($this->customerId)) {
                throw new \Exception("Je hebt al een lopende oproep. We zijn onderweg!");
            }

            // Per lidmaatschapsjaar zijn 3 oproepen gratis, daarna betaalt de klant €80.
            $used = self::countSince($this->customerId, $membership['start_date']);
            $fee = $used >= Membership::FREE_CALLS_PER_YEAR ? self::EXTRA_FEE : 0;

            $conn = Database::connect();
            $statement = $conn->prepare('INSERT INTO breakdowns (customer_id, vehicle_id, location, latitude, longitude, description, company_cost, customer_fee) VALUES (:customer_id, :vehicle_id, :location, :latitude, :longitude, :description, :company_cost, :customer_fee)');
            $statement->bindValue(':customer_id', $this->customerId);
            $statement->bindValue(':vehicle_id', $this->vehicleId);
            $statement->bindValue(':location', $this->location);
            $statement->bindValue(':latitude', $this->latitude);
            $statement->bindValue(':longitude', $this->longitude);
            $statement->bindValue(':description', $this->description);
            $statement->bindValue(':company_cost', self::COMPANY_COST);
            $statement->bindValue(':customer_fee', $fee);
            return $statement->execute();
        }

        public static function countSince(int $customerId, string $date): int {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT COUNT(*) FROM breakdowns WHERE customer_id = :customer_id AND created_at >= :date AND status != \'cancelled\'');
            $statement->bindValue(':customer_id', $customerId);
            $statement->bindValue(':date', $date);
            $statement->execute();
            return (int) $statement->fetchColumn();
        }

        public static function hasRunningCall(int $customerId): bool {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT id FROM breakdowns WHERE customer_id = :customer_id AND status IN (\'open\', \'assigned\', \'accepted\')');
            $statement->bindValue(':customer_id', $customerId);
            $statement->execute();
            return (bool) $statement->fetch();
        }

        // Alle lopende oproepen voor het admin-dashboard: open eerst, de oudste bovenaan.
        public static function getRunning(): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT b.id, b.location, b.latitude, b.longitude, b.description, b.status,
                    TIMESTAMPDIFF(MINUTE, b.created_at, NOW()) AS minutes_ago,
                    c.firstname, c.lastname, c.phone,
                    v.brand, v.model, v.license_plate,
                    CONCAT(h.firstname, \' \', h.lastname) AS helper_name
                FROM breakdowns b
                JOIN users c ON c.id = b.customer_id
                LEFT JOIN vehicles v ON v.id = b.vehicle_id
                LEFT JOIN users h ON h.id = b.helper_id
                WHERE b.status IN (\'open\', \'assigned\', \'accepted\')
                ORDER BY b.status = \'open\' DESC, b.created_at ASC');
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Geef de lopende oproep terug, of de laatste om de eindstatus te tonen.
        public static function getCurrentForCustomer(int $customerId): ?array {
            $conn = Database::connect();
            $statement = $conn->prepare("SELECT b.id, b.status, b.location,
                    CONCAT(h.firstname, ' ', h.lastname) AS helper_name, h.phone AS helper_phone
                FROM breakdowns b
                LEFT JOIN users h ON h.id = b.helper_id
                WHERE b.customer_id = :customer_id
                ORDER BY (b.status IN ('open', 'assigned', 'accepted')) DESC, b.created_at DESC, b.id DESC
                LIMIT 1");
            $statement->bindValue(':customer_id', $customerId, \PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetch(\PDO::FETCH_ASSOC) ?: null;
        }

        public static function getByCustomer(int $customerId): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT b.*, v.brand, v.model, v.license_plate,
                    CONCAT(h.firstname, \' \', h.lastname) AS helper_name, h.phone AS helper_phone
                FROM breakdowns b
                LEFT JOIN vehicles v ON v.id = b.vehicle_id
                LEFT JOIN users h ON h.id = b.helper_id
                WHERE b.customer_id = :customer_id
                ORDER BY b.created_at DESC');
            $statement->bindValue(':customer_id', $customerId);
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Een klant kan alleen zijn eigen open oproep annuleren.
        public static function cancel(int $breakdownId, int $customerId): void {
            $conn = Database::connect();
            $statement = $conn->prepare('UPDATE breakdowns SET status = \'cancelled\' WHERE id = :id AND customer_id = :customer_id AND status = \'open\'');
            $statement->bindValue(':id', $breakdownId, \PDO::PARAM_INT);
            $statement->bindValue(':customer_id', $customerId, \PDO::PARAM_INT);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new \Exception("Je kan deze oproep niet (meer) annuleren.");
            }
        }
        // De admin stuurt een pechverhelper naar een open oproep.
        public static function assignHelper(int $breakdownId, int $helperId): bool {
            $conn = Database::connect();

            $statement = $conn->prepare('SELECT id FROM users WHERE id = :id AND role = \'helper\' AND is_active = 1');
            $statement->bindValue(':id', $helperId);
            $statement->execute();
            if (!$statement->fetch()) {
                throw new \Exception("Kies een bestaande pechverhelper.");
            }

            $statement = $conn->prepare('UPDATE breakdowns SET helper_id = :helper_id, status = \'assigned\' WHERE id = :id AND status = \'open\'');
            $statement->bindValue(':helper_id', $helperId);
            $statement->bindValue(':id', $breakdownId);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new \Exception("Deze oproep is al toegewezen of bestaat niet meer.");
            }
            return true;
        }

        // De oproepen die aan deze pechverhelper toegewezen zijn en nog niet afgesloten zijn.
        // Nieuwe toewijzingen (assigned) eerst, daarna waar hij al onderweg naar is (accepted).
        public static function getByHelper(int $helperId): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT b.id, b.location, b.latitude, b.longitude, b.description, b.status,
                    TIMESTAMPDIFF(MINUTE, b.created_at, NOW()) AS minutes_ago,
                    c.firstname, c.lastname, c.phone,
                    v.brand, v.model, v.license_plate
                FROM breakdowns b
                JOIN users c ON c.id = b.customer_id
                LEFT JOIN vehicles v ON v.id = b.vehicle_id
                WHERE b.helper_id = :helper_id AND b.status IN (\'assigned\', \'accepted\')
                ORDER BY b.status = \'assigned\' DESC, b.created_at ASC');
            $statement->bindValue(':helper_id', $helperId, \PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        // De volgende drie methodes passen een oproep alleen aan als:
        //   1. ze aan DEZE pechverhelper toegewezen is (helper_id = :helper_id), en
        //   2. ze nog de juiste status heeft (je kan bv. niet afsluiten wat je nog niet geaccepteerd hebt).
        // Die controle zit in de WHERE van de UPDATE zelf. Klopt er iets niet, dan wordt er geen enkele rij
        // aangepast (rowCount() = 0) en gooien we een fout. Het helper_id komt uit de sessie, nooit uit de browser.

        // Pechverhelper zegt "ik kom eraan": de klant en de medewerker zien nu "onderweg".
        public static function accept(int $breakdownId, int $helperId): void {
            $conn = Database::connect();
            $statement = $conn->prepare('UPDATE breakdowns SET status = \'accepted\', accepted_at = NOW()
                WHERE id = :id AND helper_id = :helper_id AND status = \'assigned\'');
            $statement->bindValue(':id', $breakdownId, \PDO::PARAM_INT);
            $statement->bindValue(':helper_id', $helperId, \PDO::PARAM_INT);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new \Exception("Je kan deze oproep niet (meer) accepteren.");
            }
        }

        // Pechverhelper kan niet: de oproep gaat terug naar 'open', zodat de medewerker iemand anders kan sturen.
        public static function decline(int $breakdownId, int $helperId): void {
            $conn = Database::connect();
            $statement = $conn->prepare('UPDATE breakdowns SET status = \'open\', helper_id = NULL
                WHERE id = :id AND helper_id = :helper_id AND status = \'assigned\'');
            $statement->bindValue(':id', $breakdownId, \PDO::PARAM_INT);
            $statement->bindValue(':helper_id', $helperId, \PDO::PARAM_INT);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new \Exception("Je kan deze oproep niet (meer) weigeren.");
            }
        }

        // Pech verholpen: het dossier wordt afgesloten.
        public static function resolve(int $breakdownId, int $helperId): void {
            $conn = Database::connect();
            $statement = $conn->prepare('UPDATE breakdowns SET status = \'resolved\', resolved_at = NOW()
                WHERE id = :id AND helper_id = :helper_id AND status = \'accepted\'');
            $statement->bindValue(':id', $breakdownId, \PDO::PARAM_INT);
            $statement->bindValue(':helper_id', $helperId, \PDO::PARAM_INT);
            $statement->execute();
            if ($statement->rowCount() === 0) {
                throw new \Exception("Je kan deze oproep niet afsluiten. Accepteer ze eerst.");
            }
        }
    }
