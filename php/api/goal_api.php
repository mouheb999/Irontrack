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
    // List goals
    $stmt = $pdo->prepare('SELECT * FROM goals WHERE user_id = ? ORDER BY created_at DESC');
    $stmt->execute([$user_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (strpos($path, 'add') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('INSERT INTO goals (user_id, goal_text) VALUES (?, ?)');
        $stmt->execute([$user_id, $data['goal_text']]);
        echo json_encode(['success' => true]);
        exit;
    } elseif (strpos($path, 'update') !== false) {
        $data = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare('UPDATE goals SET goal_text = ?, achieved = ?, achieved_at = ? WHERE id = ? AND user_id = ?');
        $stmt->execute([
            $data['goal_text'],
            $data['achieved'],
            $data['achieved'] ? date('Y-m-d H:i:s') : null,
            $data['id'],
            $user_id
        ]);
        echo json_encode(['success' => true]);
        exit;
    } elseif (strpos($path, 'delete') !== false) {
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM goals WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $user_id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing id']);
        }
        exit;
    }
}
