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
    if (strpos($path, 'user_programmes') !== false) {
        // Get user programs
        $stmt = $pdo->prepare('SELECT up.id, p.name, p.description, up.enrolled_at FROM user_programs up JOIN programs p ON up.program_id = p.id WHERE up.user_id = ?');
        $stmt->execute([$user_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    } else {
        // List all programs
        $stmt = $pdo->query('SELECT * FROM programs');
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strpos($path, 'user_programmes') !== false) {
        // Assign program to user
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('INSERT INTO user_programs (user_id, program_id) VALUES (?, ?)');
        $stmt->execute([$user_id, $data['program_id']]);
        echo json_encode(['success' => true]);
        exit;
    }
}
