<?php
    namespace PechKompas;

    use PechKompas\Traits\ValidatesText;

    class User {
        use ValidatesText;

        private string $firstname = "";
        private string $lastname = "";
        private string $email = "";
        private string $phone = "";
        private string $password = "";

        public function getFirstname(): string {
            return $this->firstname;
        }

        public function setFirstname(string $firstname): self {
            $this->firstname = $this->cleanText($firstname, "je voornaam", 100);
            return $this;
        }

        public function getLastname(): string {
            return $this->lastname;
        }

        public function setLastname(string $lastname): self {
            $this->lastname = $this->cleanText($lastname, "je achternaam", 100);
            return $this;
        }

        public function getEmail(): string {
            return $this->email;
        }

        public function setEmail(string $email): self {
            $email = trim($email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                throw new \Exception("Vul een geldig e-mailadres in.");
            }
            $this->email = $email;
            return $this;
        }

        public function getPhone(): string {
            return $this->phone;
        }

        public function setPhone(string $phone): self {
            $phone = trim($phone);
            if (!preg_match('/^[0-9 +\/.\-]{8,20}$/', $phone)) {
                throw new \Exception("Vul een geldig telefoonnummer in, bv. 0470 12 34 56.");
            }
            $this->phone = $phone;
            return $this;
        }

        public function setPassword(string $password): self {
            if (empty($password)) {
                throw new \Exception("Vul je wachtwoord in.");
            }
            $this->password = $password;
            return $this;
        }

        // Een nieuwe klant staat op is_active = 0: een medewerker moet het account eerst activeren.
        public function register(): bool {
            if (strlen($this->password) < 8 || strlen($this->password) > 72) {
                throw new \Exception("Je wachtwoord moet tussen 8 en 72 tekens lang zijn.");
            }

            $conn = Database::connect();
            $statement = $conn->prepare('INSERT INTO users (firstname, lastname, email, phone, password, role, is_active) VALUES (:firstname, :lastname, :email, :phone, :password, \'customer\', 0)');
            $statement->bindValue(':firstname', $this->firstname);
            $statement->bindValue(':lastname', $this->lastname);
            $statement->bindValue(':email', $this->email);
            $statement->bindValue(':phone', $this->phone);
            $statement->bindValue(':password', password_hash($this->password, PASSWORD_DEFAULT));
            try {
                return $statement->execute();
            } catch (\PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    return false; // e-mailadres bestaat al
                }
                throw $exception;
            }
        }

        // Een medewerker maakt een klant aan: account (meteen actief) + eerste voertuig + lidmaatschap van een jaar.
        // Dat zijn drie INSERTs. Ze zitten samen in één TRANSACTIE: of alles lukt, of er wordt niets bewaard.
        //   beginTransaction() = "vanaf nu alles voorlopig bijhouden"
        //   commit()           = "alles klopt, bewaar het nu echt"
        //   rollBack()         = "er liep iets mis, maak alles sinds beginTransaction() ongedaan"
        // Vehicle::save() en Membership::save() gebruiken dezelfde verbinding (Database::connect() geeft altijd
        // dezelfde PDO terug), dus ze vallen automatisch binnen deze transactie.
        // Geeft het id van de nieuwe klant terug.
        public function createCustomer(Vehicle $vehicle): int {
            if (strlen($this->password) < 8 || strlen($this->password) > 72) {
                throw new \Exception("Het wachtwoord moet tussen 8 en 72 tekens lang zijn.");
            }

            $conn = Database::connect();
            $conn->beginTransaction();
            try {
                $statement = $conn->prepare('INSERT INTO users (firstname, lastname, email, phone, password, role, is_active) VALUES (:firstname, :lastname, :email, :phone, :password, \'customer\', 1)');
                $statement->bindValue(':firstname', $this->firstname);
                $statement->bindValue(':lastname', $this->lastname);
                $statement->bindValue(':email', $this->email);
                $statement->bindValue(':phone', $this->phone);
                $statement->bindValue(':password', password_hash($this->password, PASSWORD_DEFAULT));
                $statement->execute();
                $customerId = (int) $conn->lastInsertId();

                $vehicle->setUserId($customerId)->save();

                $membership = new Membership();
                $membership->setUserId($customerId)->save();

                $conn->commit();
                return $customerId;
            } catch (\Throwable $e) {
                $conn->rollBack();
                if ($e instanceof \PDOException && $e->getCode() === '23000') {
                    throw new \Exception("Er bestaat al een account met het e-mailadres " . $this->email . ".");
                }
                throw $e;
            }
        }

        public function login(): bool {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT id, firstname, password, role, is_active FROM users WHERE email = :email');
            $statement->bindValue(':email', $this->email);
            $statement->execute();
            $user = $statement->fetch(\PDO::FETCH_ASSOC);

            if (!$user || !password_verify($this->password, $user['password'])) {
                return false;
            }
            if ((int) $user['is_active'] !== 1) {
                throw new \Exception("Je account is nog niet geactiveerd. Een medewerker van PechKompas keurt je aanvraag zo snel mogelijk goed.");
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['firstname'] = $user['firstname'];
            $_SESSION['role'] = $user['role'];
            return true;
        }

        // Alle actieve pechverhelpers, met hoeveel oproepen ze nu onder handen hebben.
        public static function getHelpers(): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT u.id, u.firstname, u.lastname,
                    (SELECT COUNT(*) FROM breakdowns b WHERE b.helper_id = u.id AND b.status IN (\'assigned\', \'accepted\')) AS busy
                FROM users u
                WHERE u.role = \'helper\' AND u.is_active = 1
                ORDER BY u.firstname');
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Alle klanten met de einddatum van hun laatste lidmaatschap (NULL als ze er geen hebben).
        // Klanten die nog op activatie wachten (is_active = 0) komen bovenaan, de nieuwste eerst.
        public static function getCustomers(): array {
            $conn = Database::connect();
            $statement = $conn->prepare('SELECT u.id, u.firstname, u.lastname, u.email, u.phone, u.is_active,
                    (SELECT MAX(m.end_date) FROM memberships m WHERE m.user_id = u.id) AS membership_end
                FROM users u
                WHERE u.role = \'customer\'
                ORDER BY u.is_active ASC, u.created_at DESC');
            $statement->execute();
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        }

        // Een klantaccount activeren (true) of deactiveren (false).
        // Werkt alleen op klanten: zo kan niemand via dit stukje code een medewerker of pechverhelper uitschakelen.
        public static function setActive(int $userId, bool $active): void {
            $conn = Database::connect();

            $statement = $conn->prepare('SELECT id FROM users WHERE id = :id AND role = \'customer\'');
            $statement->bindValue(':id', $userId);
            $statement->execute();
            if (!$statement->fetch()) {
                throw new \Exception("Deze klant bestaat niet.");
            }

            $statement = $conn->prepare('UPDATE users SET is_active = :is_active WHERE id = :id AND role = \'customer\'');
            $statement->bindValue(':is_active', $active ? 1 : 0, \PDO::PARAM_INT);
            $statement->bindValue(':id', $userId, \PDO::PARAM_INT);
            $statement->execute();
        }

        public static function isLoggedIn(): bool {
            return isset($_SESSION['user_id']);
        }

        public static function hasRole(string $role): bool {
            return self::isLoggedIn() && ($_SESSION['role'] ?? '') === $role;
        }

        public static function logout(): void {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
        }
    }
