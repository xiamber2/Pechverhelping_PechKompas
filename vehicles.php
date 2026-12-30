<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;
use PechKompas\Vehicle;

if (!User::hasRole('customer')) {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['delete_id'])) {
            Vehicle::delete((int) $_POST['delete_id'], $userId);
            $success = 'Je voertuig is verwijderd.';
        } else {
            $vehicle = new Vehicle();
            $vehicle->setUserId($userId);
            $vehicle->setBrand($_POST['brand'] ?? '');
            $vehicle->setModel($_POST['model'] ?? '');
            $vehicle->setLicensePlate($_POST['license_plate'] ?? '');
            $vehicle->save();
            $success = 'Je voertuig is toegevoegd.';
        }
    } catch (Exception $exception) {
        $error = $exception->getMessage();
    }
}

$vehicles = Vehicle::getByUser($userId);
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn voertuigen – PechKompas</title>
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <?php include_once(__DIR__ . "/header.inc.php"); ?>

    <main class="dashboard dashboard--narrow">
        <h1 class="dashboard__title">Mijn voertuigen</h1>
        <p class="dashboard__text">Voeg je voertuigen toe zodat de pechverhelper weet met welke auto je in panne staat.</p>

        <?php if ($success): ?><p class="form__success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <?php if ($error): ?><p class="form__error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <form action="vehicles.php" method="post" class="panic form">
            <h2 class="panic__title">Voertuig toevoegen</h2>
            <div class="form__field">
                <label for="brand">Merk</label>
                <input type="text" name="brand" id="brand" maxlength="100" required>
            </div>
            <div class="form__field">
                <label for="model">Model</label>
                <input type="text" name="model" id="model" maxlength="100" required>
            </div>
            <div class="form__field">
                <label for="license_plate">Nummerplaat</label>
                <input type="text" name="license_plate" id="license_plate" maxlength="20" placeholder="bv. 1-ABC-123" required>
            </div>
            <button type="submit" class="btn btn--primary">Voertuig opslaan</button>
        </form>

        <?php if (!empty($vehicles)): ?>
            <section class="history">
                <h2 class="history__title">Mijn voertuigen</h2>
                <ul class="history__list">
                    <?php foreach ($vehicles as $vehicle): ?>
                        <li class="history__item">
                            <div>
                                <strong><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <p><?= htmlspecialchars($vehicle['license_plate'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <form action="vehicles.php" method="post">
                                <input type="hidden" name="delete_id" value="<?= (int) $vehicle['id'] ?>">
                                <button type="submit" class="btn btn--outline">Verwijderen</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php else: ?>
            <p class="dashboard__text">Je hebt nog geen voertuigen toegevoegd.</p>
        <?php endif; ?>
    </main>
</body>
</html>
