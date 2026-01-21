<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];

function getStartOfWeek($date) {
    $dt = new DateTime($date);
    $dt->modify('Monday this week');
    return $dt->format('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Log a new session
    $data = json_decode(file_get_contents('php://input'), true);
    $programme = $data['programme'] ?? null;
    $notes = $data['notes'] ?? '';
    $date = date('Y-m-d');
    
    if (!$programme) {
        http_response_code(400);
        echo json_encode(['error' => 'Missing programme']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO workouts (user_id, workout_date, notes, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$user_id, $date, $programme . ($notes ? (': ' . $notes) : '')]);
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Fetch all sessions for the current week
    $today = date('Y-m-d');
    $startOfWeek = getStartOfWeek($today);
    $stmt = $pdo->prepare('SELECT id, workout_date, notes, created_at FROM workouts WHERE user_id = ? AND workout_date >= ? ORDER BY workout_date, created_at');
    $stmt->execute([$user_id, $startOfWeek]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Number sessions for the week
    foreach ($sessions as $i => &$session) {
        $session['session_number'] = $i + 1;
    }
    echo json_encode(['sessions' => $sessions]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
