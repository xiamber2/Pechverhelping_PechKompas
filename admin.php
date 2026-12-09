<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if (!User::hasRole('admin')) {
    header('Location: index.php');
    exit;
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oproepen – PechKompas</title>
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
                <h1 class="dashboard__title">Inkomende oproepen</h1>
                <p class="dashboard__text">Nieuwe oproepen verschijnen hier vanzelf. Je hoeft de pagina niet te herladen.</p>
            </div>
            <p class="live" id="live-status" aria-live="polite">Verbinden…</p>
        </div>

        <!-- Wordt gevuld door js/admin.js via AJAX (ajax/getBreakdowns.php) -->
        <section class="calls" id="breakdowns" aria-live="polite"></section>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/admin.js"></script>
</body>
</html>
