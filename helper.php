<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if (!User::hasRole('helper')) {
    header('Location: index.php');
    exit;
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn oproepen – PechKompas</title>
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
                <h1 class="dashboard__title">Mijn oproepen</h1>
                <p class="dashboard__text">Oproepen die een medewerker aan jou toewijst, verschijnen hier vanzelf.</p>
            </div>
            <p class="live" id="live-status" aria-live="polite">Verbinden…</p>
        </div>

        <!-- js/helper.js meldt hier wat er gebeurd is (ook voor schermlezers) -->
        <p class="customers__message" id="helper-message" role="status"></p>

        <!-- Wordt gevuld door js/helper.js via AJAX (ajax/getMyAssignments.php) -->
        <section class="calls" id="assignments" aria-live="polite"></section>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
    <script src="js/helper.js"></script>
</body>
</html>
