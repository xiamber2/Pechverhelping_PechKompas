<?php
include_once(__DIR__ . "/bootstrap.php");

use PechKompas\User;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    User::logout();
    header('Location: login.php?logout=1');
    exit;
}
header('Location: login.php');
exit;
