<?php
require_once __DIR__ . '/../bootstrap.php';

use PechKompas\Breakdown;
use PechKompas\User;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!User::hasRole('customer')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Log opnieuw in om je oproep te volgen.']);
    exit;
}

try {
    $call = Breakdown::getCurrentForCustomer((int) $_SESSION['user_id']);
    echo json_encode(['status' => 'success', 'message' => 'Status opgehaald.', 'data' => $call], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'De oproepstatus kon niet worden opgehaald.']);
}
