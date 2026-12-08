<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechKompas\Breakdown;
use PechKompas\User;

header('Content-Type: application/json');

if (!User::hasRole('customer')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Geen toegang.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Gebruik POST.']);
    exit;
}

$breakdownId = (int) ($_POST['breakdown_id'] ?? 0);
$customerId = (int) $_SESSION['user_id'];

try {
    Breakdown::cancel($breakdownId, $customerId);
    echo json_encode(['status' => 'success', 'message' => 'Je oproep is geannuleerd.']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
