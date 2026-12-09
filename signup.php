<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if (User::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$firstname = '';
$lastname = '';
$email = '';
$phone = '';
if (!empty($_POST)) {
    $firstname = $_POST['firstname'] ?? '';
    $lastname = $_POST['lastname'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    try {
        $user = new User();
        $user->setFirstname($firstname);
        $user->setLastname($lastname);
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setPassword($_POST['password'] ?? '');

        if ($user->register()) {
            header('Location: login.php?registered=1');
            exit;
        } else {
            $error = 'Dit e-mailadres is al geregistreerd.';
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registreren – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <main class="auth">
        <section class="auth__hero">
            <img src="Images/LoginPage.png" alt="Een pechverhelper van PechKompas helpt een bestuurder langs de autosnelweg. Samen weer op weg.">
        </section>

        <section class="auth__panel">
            <img src="Images/Logo.png" alt="PechKompas" class="auth__logo">
            <h1 class="auth__title">Word klant</h1>
            <p class="auth__subtitle">Vraag je lidmaatschap aan</p>

            <?php if (isset($error)): ?><p class="form__error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

            <form action="" method="post" class="form">
                <div class="form__row">
                    <div class="form__field">
                        <label for="firstname">Voornaam</label>
                        <input type="text" name="firstname" id="firstname" class="form__plain" value="<?= htmlspecialchars($firstname, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="given-name">
                    </div>
                    <div class="form__field">
                        <label for="lastname">Achternaam</label>
                        <input type="text" name="lastname" id="lastname" class="form__plain" value="<?= htmlspecialchars($lastname, ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required autocomplete="family-name">
                    </div>
                </div>
                <div class="form__field">
                    <label for="email">E-mailadres</label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input type="email" name="email" id="email" placeholder="je@voorbeeld.be" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" maxlength="254" required autocomplete="email">
                    </div>
                </div>
                <div class="form__field">
                    <label for="phone">Gsm-nummer</label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg>
                        <input type="tel" name="phone" id="phone" placeholder="0470 12 34 56" value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>" maxlength="20" required autocomplete="tel">
                    </div>
                </div>
                <div class="form__field">
                    <label for="password">Wachtwoord <span class="form__hint">(minstens 8 tekens)</span></label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/><path d="M12 15v2"/></svg>
                        <input type="password" name="password" id="password" minlength="8" maxlength="72" required autocomplete="new-password">
                        <button type="button" class="form__toggle" aria-label="Toon wachtwoord" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <p class="form__note">Na je aanvraag activeert een medewerker je account. Daarna kun je inloggen en pechhulp aanvragen.</p>
                <button type="submit" class="btn btn--primary">Aanvraag versturen</button>
                <p class="form__link">Al een account? <a href="login.php">Inloggen</a></p>
            </form>
        </section>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/script.js"></script>
</body>
</html>
