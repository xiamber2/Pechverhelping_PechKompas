<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\Membership;
use PechKompas\User;
use PechKompas\Vehicle;

if (!User::hasRole('admin')) {
    header('Location: index.php');
    exit;
}

// Zelfde beveiliging als het lidmaatschapsformulier in customers.php: een geheim token in de sessie,
// zodat een andere website dit formulier niet stiekem kan versturen (CSRF).
$_SESSION['customer_new_token'] ??= bin2hex(random_bytes(32));

$fields = ['firstname', 'lastname', 'email', 'phone', 'brand', 'model', 'license_plate'];
$values = array_fill_keys($fields, '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $field) {
        $values[$field] = (string) ($_POST[$field] ?? '');
    }

    try {
        if (!hash_equals($_SESSION['customer_new_token'], (string) ($_POST['token'] ?? ''))) {
            throw new Exception('Vernieuw de pagina en probeer het opnieuw.');
        }

        // Eerst alles controleren met de setters. Loopt hier iets mis, dan is er nog niets in de databank gebeurd.
        $user = new User();
        $user->setFirstname($values['firstname']);
        $user->setLastname($values['lastname']);
        $user->setEmail($values['email']);
        $user->setPhone($values['phone']);
        $user->setPassword((string) ($_POST['password'] ?? ''));

        $vehicle = new Vehicle();
        $vehicle->setBrand($values['brand']);
        $vehicle->setModel($values['model']);
        $vehicle->setLicensePlate($values['license_plate']);

        // Dan alles samen bewaren, in één transactie.
        $user->createCustomer($vehicle);

        // Dezelfde melding als in customers.php (zie membership_message daar).
        $_SESSION['membership_message'] = 'Klant ' . $user->getFirstname() . ' ' . $user->getLastname() . ' is aangemaakt en kan meteen inloggen.';
        header('Location: customers.php', true, 303);
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        $error = 'Het opslaan is mislukt. Er is niets bewaard. Probeer het opnieuw.';
    }
}

$start = date('d/m/Y');
$end = date('d/m/Y', strtotime('+1 year'));
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuwe klant – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include_once(__DIR__ . "/header.inc.php"); ?>

    <main class="dashboard dashboard--narrow">
        <p class="form__link form__link--back"><a href="customers.php">← Terug naar klanten</a></p>
        <h1 class="dashboard__title">Nieuwe klant</h1>
        <p class="dashboard__text">De klant kan meteen inloggen met het e-mailadres en wachtwoord dat je hier invult.</p>

        <?php if (isset($error)): ?><p class="form__error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <form action="" method="post" class="form">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['customer_new_token'], ENT_QUOTES, 'UTF-8') ?>">

            <fieldset class="form__group">
                <legend class="form__legend">Klant</legend>
                <div class="form__row">
                    <div class="form__field">
                        <label for="firstname">Voornaam</label>
                        <input type="text" name="firstname" id="firstname" class="form__plain" value="<?= htmlspecialchars($values['firstname'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="off">
                    </div>
                    <div class="form__field">
                        <label for="lastname">Achternaam</label>
                        <input type="text" name="lastname" id="lastname" class="form__plain" value="<?= htmlspecialchars($values['lastname'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="off">
                    </div>
                </div>
                <div class="form__field">
                    <label for="email">E-mailadres</label>
                    <input type="email" name="email" id="email" class="form__plain" placeholder="klant@voorbeeld.be" value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>" maxlength="254" required autocomplete="off">
                </div>
                <div class="form__field">
                    <label for="phone">Gsm-nummer</label>
                    <input type="tel" name="phone" id="phone" class="form__plain" placeholder="0470 12 34 56" value="<?= htmlspecialchars($values['phone'], ENT_QUOTES, 'UTF-8') ?>" maxlength="20" required autocomplete="off">
                </div>
                <div class="form__field">
                    <label for="password">Wachtwoord <span class="form__hint">(minstens 8 tekens, geef het door aan de klant)</span></label>
                    <div class="form__input">
                        <input type="password" name="password" id="password" class="form__plain" minlength="8" maxlength="72" required autocomplete="new-password">
                        <button type="button" class="form__toggle" aria-label="Toon wachtwoord" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form__group">
                <legend class="form__legend">Eerste voertuig</legend>
                <div class="form__row">
                    <div class="form__field">
                        <label for="brand">Merk</label>
                        <input type="text" name="brand" id="brand" class="form__plain" placeholder="Volkswagen" value="<?= htmlspecialchars($values['brand'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="off">
                    </div>
                    <div class="form__field">
                        <label for="model">Model</label>
                        <input type="text" name="model" id="model" class="form__plain" placeholder="Golf" value="<?= htmlspecialchars($values['model'], ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="off">
                    </div>
                </div>
                <div class="form__field">
                    <label for="license_plate">Nummerplaat</label>
                    <input type="text" name="license_plate" id="license_plate" class="form__plain" placeholder="1-ABC-123" value="<?= htmlspecialchars($values['license_plate'], ENT_QUOTES, 'UTF-8') ?>" maxlength="20" required autocomplete="off">
                </div>
            </fieldset>

            <fieldset class="form__group">
                <legend class="form__legend">Lidmaatschap</legend>
                <p class="form__note">Eén jaar, van <strong><?= $start ?></strong> tot <strong><?= $end ?></strong>, voor <strong>€<?= number_format(Membership::YEAR_PRICE, 2, ',', '.') ?></strong> excl. btw. Inbegrepen: <?= Membership::FREE_CALLS_PER_YEAR ?> gratis oproepen.</p>
            </fieldset>

            <button type="submit" class="btn btn--primary">Klant aanmaken</button>
        </form>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/script.js"></script>
</body>
</html>
