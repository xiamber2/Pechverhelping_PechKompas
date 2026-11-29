<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechKompas\Breakdown;
use PechKompas\User;

header('Content-Type: application/json');

if (!User::hasRole('admin')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Geen toegang.']);
    exit;
}

try {
    echo json_encode([
        'status' => 'success',
        'data' => [
            'breakdowns' => Breakdown::getRunning(),
            'helpers' => User::getHelpers(),
        ],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'De oproepen konden niet geladen worden.']);
}
