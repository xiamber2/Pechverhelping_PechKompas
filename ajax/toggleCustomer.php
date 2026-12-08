<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechKompas\User;

header('Content-Type: application/json');

// Alleen een ingelogde medewerker mag accounts (de)activeren.
// Een klant die dit bestand via de console aanroept, krijgt hier al een 403.
if (!User::hasRole('admin')) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Geen toegang.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Gebruik POST.']);
    exit;
}

$customerId = (int) ($_POST['customer_id'] ?? 0);
$active = ($_POST['active'] ?? '') === '1';

try {
    User::setActive($customerId, $active);
    echo json_encode([
        'status' => 'success',
        'message' => $active ? 'Het account is geactiveerd.' : 'Het account is gedeactiveerd.',
        'data' => ['id' => $customerId, 'active' => $active],
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
