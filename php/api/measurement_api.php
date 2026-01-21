<?php
session_start();
require_once '../db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$user_id = $_SESSION['user_id'];

$path = $_SERVER['REQUEST_URI'];

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // List measurements
    $stmt = $pdo->prepare('SELECT * FROM measurements WHERE user_id = ? ORDER BY measurement_date DESC');
    $stmt->execute([$user_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strpos($path, 'add') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('INSERT INTO measurements (user_id, measurement_date, weight, body_fat, muscle_mass, notes) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $user_id,
            $data['measurement_date'],
            $data['weight'] ?? null,
            $data['body_fat'] ?? null,
            $data['muscle_mass'] ?? null,
            $data['notes'] ?? null
        ]);
        echo json_encode(['success' => true]);
        exit;
    }
}
