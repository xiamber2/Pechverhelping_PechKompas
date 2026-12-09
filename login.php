<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if (User::isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$email = '';
if (!empty($_POST)) {
    $email = $_POST['email'] ?? '';
    try {
        $user = new User();
        $user->setEmail($email);
        $user->setPassword($_POST['password'] ?? '');

        if ($user->login()) {
            header('Location: index.php');
            exit;
        } else {
            $error = 'E-mailadres of wachtwoord is niet juist.';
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
    <title>Inloggen – PechKompas</title>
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
            <h1 class="auth__title">Welkom terug</h1>
            <p class="auth__subtitle">Log in op je account</p>

            <?php if (isset($_GET['registered'])): ?><p class="form__success">Je aanvraag is ontvangen! Zodra een medewerker je account heeft geactiveerd, kun je inloggen.</p><?php endif; ?>
            <?php if (isset($_GET['logout'])): ?><p class="form__success">Je bent uitgelogd. Tot de volgende keer!</p><?php endif; ?>
            <?php if (isset($error)): ?><p class="form__error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

            <form action="" method="post" class="form">
                <div class="form__field">
                    <label for="email">E-mailadres</label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input type="email" name="email" id="email" placeholder="je@voorbeeld.be" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
                    </div>
                </div>
                <div class="form__field">
                    <label for="password">Wachtwoord</label>
                    <div class="form__input">
                        <svg class="form__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/><path d="M12 15v2"/></svg>
                        <input type="password" name="password" id="password" required autocomplete="current-password">
                        <button type="button" class="form__toggle" aria-label="Toon wachtwoord" aria-pressed="false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn btn--primary">Inloggen</button>
                <p class="form__link">Nog geen account? <a href="signup.php">Registreren</a></p>
            </form>
        </section>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/script.js"></script>
</body>
</html>
