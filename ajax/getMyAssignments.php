<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechKompas\Breakdown;
use PechKompas\User;

header('Content-Type: application/json');
header('Cache-Control: no-store');

if (!User::hasRole('helper')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Geen toegang.']);
    exit;
}

try {
    // Het id komt uit de sessie: een pechverhelper ziet zo altijd alleen zijn eigen oproepen.
    echo json_encode([
        'status' => 'success',
        'message' => 'Oproepen opgehaald.',
        'data' => Breakdown::getByHelper((int) $_SESSION['user_id']),
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Je oproepen konden niet geladen worden.']);
}
