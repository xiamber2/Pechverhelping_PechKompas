<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if (!User::isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Elke rol krijgt zijn eigen dashboard.
if (User::hasRole('admin')) {
    header('Location: admin.php');
    exit;
}
if (User::hasRole('customer')) {
    header('Location: customer.php');
    exit;
}
if (User::hasRole('helper')) {
    header('Location: helper.php');
    exit;
}
?><!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – PechKompas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php include __DIR__ . '/stylesheet.inc.php'; ?>
</head>
<body>
    <?php include_once(__DIR__ . "/header.inc.php"); ?>

    <main class="dashboard">
        <h1 class="dashboard__title">Welkom, <?= htmlspecialchars($_SESSION['firstname'], ENT_QUOTES, 'UTF-8') ?>!</h1>
        <p class="dashboard__text">Het dashboard voor pechverhelpers volgt in een volgend issue.</p>
    </main>

    <?php include_once(__DIR__ . "/callbar.inc.php"); ?>
</body>
</html>
