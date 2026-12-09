<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;
use PechKompas\Membership;

if (!User::hasRole('admin')) {
    header('Location: index.php');
    exit;
}

$_SESSION['membership_token'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['membership_token'], (string) ($_POST['token'] ?? ''))) {
            throw new DomainException('Vernieuw de pagina en probeer het opnieuw.');
        }
        Membership::startOrRenew((int) ($_POST['customer_id'] ?? 0), (string) ($_POST['end_date'] ?? ''));
        $_SESSION['membership_message'] = 'Het lidmaatschap is opgeslagen.';
    } catch (DomainException $e) {
        $_SESSION['membership_message'] = $e->getMessage();
    } catch (Throwable $e) {
        $_SESSION['membership_message'] = 'Het opslaan is mislukt. Probeer het opnieuw.';
    }
    header('Location: customers.php', true, 303);
    exit;
}
$message = $_SESSION['membership_message'] ?? '';
unset($_SESSION['membership_message']);
$customers = User::getCustomers();
$waiting = count(array_filter($customers, fn($c) => (int) $c['is_active'] === 0));
$today = date('Y-m-d');
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klanten – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <?php include_once(__DIR__ . "/header.inc.php"); ?>

    <main class="dashboard">
        <div class="dashboard__head">
            <div>
                <h1 class="dashboard__title">Klanten</h1>
                <p class="dashboard__text">Activeer een account met de schakelaar. Pas daarna kan de klant inloggen.</p>
            </div>
            <div class="dashboard__actions">
                <!-- js/customers.js past deze teller aan na elke klik op een schakelaar -->
                <p class="badge badge--red" id="waiting-count"<?= $waiting === 0 ? ' hidden' : '' ?>><?= $waiting ?> wacht<?= $waiting === 1 ? '' : 'en' ?> op activatie</p>
                <a href="customer-new.php" class="btn btn--primary btn--inline">+ Nieuwe klant</a>
            </div>
        </div>

        <!-- js/customers.js schrijft hier wat er gebeurd is, zodat ook een schermlezer het hoort -->
        <p class="customers__message" id="customers-message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>

        <?php if (count($customers) === 0): ?>
            <p class="calls__empty">Er zijn nog geen klanten.</p>
        <?php else: ?>
            <div class="customers">
                <table class="customers__table">
                    <thead>
                        <tr>
                            <th scope="col">Naam</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Telefoon</th>
                            <th scope="col">Lidmaatschap tot</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actief</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer):
                            $active = (int) $customer['is_active'] === 1;
                            $name = $customer['firstname'] . ' ' . $customer['lastname'];
                            $end = $customer['membership_end'];
                        ?>
                            <tr class="customers__row<?= $active ? '' : ' customers__row--waiting' ?>">
                                <th scope="row"><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></th>
                                <td><a href="mailto:<?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($customer['email'], ENT_QUOTES, 'UTF-8') ?></a></td>
                                <td><?= htmlspecialchars($customer['phone'] ?? '–', ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if ($end === null): ?>
                                        <span class="customers__muted">Geen lidmaatschap</span>
                                    <?php else: ?>
                                        <?= htmlspecialchars(date('d/m/Y', strtotime($end)), ENT_QUOTES, 'UTF-8') ?>
                                        <?php if ($end < $today): ?><span class="badge badge--red">Verlopen</span><?php endif; ?>
                                    <?php endif; ?>
                                    <form method="post" action="customers.php">
                                        <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['membership_token'], ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="customer_id" value="<?= (int) $customer['id'] ?>">
                                        <input type="hidden" name="end_date" value="<?= htmlspecialchars($end ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        <button class="btn btn--ghost" type="submit"><?= $end === null || $end < $today ? 'Jaarlidmaatschap starten' : 'Een jaar verlengen' ?></button>
                                    </form>
                                </td>
                                <td>
                                    <span class="badge <?= $active ? 'badge--green' : 'badge--yellow' ?>" data-status><?= $active ? 'Actief' : 'Wacht op activatie' ?></span>
                                </td>
                                <td>
                                    <button type="button" class="switch" role="switch"
                                        aria-checked="<?= $active ? 'true' : 'false' ?>"
                                        aria-label="Account van <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?> actief"
                                        data-id="<?= (int) $customer['id'] ?>"
                                        data-name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="switch__knob" aria-hidden="true"></span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/customers.js"></script>
</body>
</html>
