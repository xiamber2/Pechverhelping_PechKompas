<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\Breakdown;
use PechKompas\Membership;
use PechKompas\User;
use PechKompas\Vehicle;

if (!User::hasRole('customer')) {
    header('Location: index.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

$location = '';
$description = '';
if (!empty($_POST)) {
    $location = $_POST['location'] ?? '';
    $description = $_POST['description'] ?? '';
    try {
        $breakdown = new Breakdown();
        $breakdown->setCustomerId($userId);
        $breakdown->setVehicleId(!empty($_POST['vehicle_id']) ? (int) $_POST['vehicle_id'] : null);
        $breakdown->setLocation($location);
        $breakdown->setCoordinates($_POST['latitude'] ?? '', $_POST['longitude'] ?? '');
        $breakdown->setDescription($description);
        $breakdown->save();
        header('Location: customer.php?called=1');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$membership = Membership::getActive($userId);
$vehicles = Vehicle::getByUser($userId);
$breakdowns = Breakdown::getByCustomer($userId);
$used = $membership ? Breakdown::countSince($userId, $membership['start_date']) : 0;
$freeLeft = max(0, Membership::FREE_CALLS_PER_YEAR - $used);
$current = Breakdown::getCurrentForCustomer($userId);
$running = $current && in_array($current['status'], ['open', 'assigned', 'accepted'], true) ? $current : null;

$statusLabels = [
    'open' => 'Ontvangen',
    'assigned' => 'Pechverhelper toegewezen',
    'accepted' => 'Pechverhelper onderweg',
    'resolved' => 'Opgelost',
    'cancelled' => 'Geannuleerd',
];
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pechhulp – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <?php include_once(__DIR__ . "/header.inc.php"); ?>

    <main class="dashboard dashboard--narrow">
        <h1 class="dashboard__title">Hallo, <?= htmlspecialchars($_SESSION['firstname'], ENT_QUOTES, 'UTF-8') ?></h1>

        <?php if ($membership): ?>
            <p class="dashboard__text">Lidmaatschap geldig tot <?= date('d/m/Y', strtotime($membership['end_date'])) ?> · nog <strong><?= $freeLeft ?> van <?= Membership::FREE_CALLS_PER_YEAR ?></strong> gratis oproepen dit jaar</p>
        <?php else: ?>
            <p class="form__error">Je hebt geen geldig lidmaatschap. Bel ons om je lidmaatschap te (her)activeren.</p>
        <?php endif; ?>

        <?php if (isset($_GET['called'])): ?><p id="call-sent" class="form__success">Je oproep is verstuurd! Een medewerker stuurt zo snel mogelijk een pechverhelper.</p><?php endif; ?>
        <?php if (isset($error)): ?><p class="form__error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

        <?php if ($running): ?>
            <section class="panic panic--running" id="running-call" aria-live="polite">
                <span class="badge <?= $running['status'] === 'open' ? 'badge--red' : 'badge--yellow' ?>"><?= $statusLabels[$running['status']] ?></span>
                <h2 class="panic__title">
                    <?php if ($running['status'] === 'open'): ?>
                        We hebben je oproep ontvangen
                    <?php elseif ($running['status'] === 'assigned'): ?>
                        We verwittigen een pechverhelper
                    <?php else: ?>
                        <?= htmlspecialchars($running['helper_name'], ENT_QUOTES, 'UTF-8') ?> is onderweg naar je
                    <?php endif; ?>
                </h2>
                <a class="btn btn--primary" id="helper-phone" <?= $running['status'] === 'accepted' && !empty($running['helper_phone']) ? 'href="tel:' . htmlspecialchars($running['helper_phone'], ENT_QUOTES, 'UTF-8') . '"' : 'hidden' ?>>Bel je pechverhelper</a>
                <div id="cancel-controls" <?= $running['status'] !== 'open' ? 'hidden' : '' ?>>
                    <button type="button" class="btn btn--ghost" id="cancel-call">Oproep annuleren</button>
                    <div id="cancel-confirmation" hidden>
                        <p>Ben je zeker dat je deze oproep wilt annuleren?</p>
                        <button type="button" class="btn btn--primary" id="confirm-cancel" data-call-id="<?= (int) $running['id'] ?>">Ja, annuleer</button>
                        <button type="button" class="btn btn--ghost" id="keep-call">Nee, behoud oproep</button>
                    </div>
                </div>
                <p class="call-location">📍 <?= htmlspecialchars($running['location'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="panic__tip">Blijf veilig achter de vangrail en trek je fluohesje aan.</p>
            </section>
            <p id="call-update" role="status"></p>
        <?php endif; ?>
        <?php if ($membership): ?>
            <div id="call-form" <?= $running ? 'hidden' : '' ?>>
            <form action="" method="post" class="panic form">
                <h2 class="panic__title">Sta je in panne?</h2>
                <p class="panic__text">Vul je locatie in en wij sturen een pechverhelper.<?php if ($freeLeft === 0): ?> <strong>Let op: je hebt je 3 gratis oproepen gebruikt, deze oproep kost €80.</strong><?php endif; ?></p>

                <div class="form__field">
                    <label for="location">Waar sta je?</label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.1 7-12a7 7 0 0 0-14 0c0 5.9 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <input type="text" name="location" id="location" placeholder="bv. E19 richting Antwerpen, km 23" value="<?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?>" maxlength="255" required>
                    </div>
                    <button type="button" class="btn btn--ghost" id="use-location">📍 Gebruik mijn huidige locatie</button>
                    <p class="form__hint" id="location-status" role="status"></p>
                    <input type="hidden" name="latitude" id="latitude">
                    <input type="hidden" name="longitude" id="longitude">
                </div>

                <?php if (!empty($vehicles)): ?>
                    <div class="form__field">
                        <label for="vehicle">Voertuig</label>
                        <select name="vehicle_id" id="vehicle" class="form__select">
                            <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?= $vehicle['id'] ?>"><?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'] . ' · ' . $vehicle['license_plate'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <p class="form__hint">Je hebt nog geen voertuig toegevoegd. <a href="vehicles.php">Voeg eerst een voertuig toe</a>.</p>
                <?php endif; ?>

                <div class="form__field">
                    <label for="description">Wat is er aan de hand? <span class="form__hint">(optioneel)</span></label>
                    <textarea name="description" id="description" rows="3" maxlength="1000" class="form__textarea" placeholder="bv. Motor valt stil, rook onder de motorkap"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <button type="submit" class="btn btn--primary btn--panic">Ik sta in panne</button>
            </form>
            </div>
        <?php endif; ?>

        <?php if (!empty($breakdowns)): ?>
            <section class="history">
                <h2 class="history__title">Mijn oproepen</h2>
                <ul class="history__list">
                    <?php foreach ($breakdowns as $item): ?>
                        <li class="history__item" data-call-id="<?= (int) $item['id'] ?>">
                            <div>
                                <strong><?= date('d/m/Y H:i', strtotime($item['created_at'])) ?></strong>
                                <p><?= htmlspecialchars($item['location'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="badge <?= in_array($item['status'], ['open', 'assigned', 'accepted']) ? 'badge--yellow' : 'badge--green' ?>"><?= $statusLabels[$item['status']] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/customer.js"></script>
</body>
</html>
