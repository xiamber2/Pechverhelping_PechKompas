<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechKompas\Breakdown;
use PechKompas\User;

header('Content-Type: application/json');

// Alleen een ingelogde pechverhelper. Een klant of medewerker krijgt hier al een 403.
if (!User::hasRole('helper')) {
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
$action = $_POST['action'] ?? '';

// Niet het helper_id uit $_POST: dan zou iemand via de console het id van een collega kunnen sturen.
$helperId = (int) $_SESSION['user_id'];

$messages = [
    'accept' => 'Je bent onderweg. De klant en de medewerker zien dat nu.',
    'decline' => 'Oproep geweigerd. De medewerker stuurt iemand anders.',
    'resolve' => 'Dossier afgesloten. Goed gedaan!',
];

if (!isset($messages[$action])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Onbekende actie.']);
    exit;
}

try {
    if ($action === 'accept') {
        Breakdown::accept($breakdownId, $helperId);
    } elseif ($action === 'decline') {
        Breakdown::decline($breakdownId, $helperId);
    } else {
        Breakdown::resolve($breakdownId, $helperId);
    }
    echo json_encode(['status' => 'success', 'message' => $messages[$action]]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
