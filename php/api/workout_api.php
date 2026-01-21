<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once '../db.php';
header('Content-Type: application/json');

/**
 * Determines the muscle group for an exercise based on its name
 * @param string $exerciseName The name of the exercise
 * @return string The muscle group
 */
function determineMusclGroup($exerciseName) {
    $exerciseName = strtolower($exerciseName);
    
    // Chest exercises
    if (strpos($exerciseName, 'developpe') !== false || 
        strpos($exerciseName, 'bench') !== false || 
        strpos($exerciseName, 'chest') !== false || 
        strpos($exerciseName, 'pectoraux') !== false) {
        return 'Chest';
    }
    
    // Leg exercises
    if (strpos($exerciseName, 'squat') !== false || 
        strpos($exerciseName, 'leg') !== false || 
        strpos($exerciseName, 'jambe') !== false || 
        strpos($exerciseName, 'cuisse') !== false) {
        return 'Legs';
    }
    
    // Back exercises
    if (strpos($exerciseName, 'deadlift') !== false || 
        strpos($exerciseName, 'row') !== false || 
        strpos($exerciseName, 'pull') !== false || 
        strpos($exerciseName, 'traction') !== false || 
        strpos($exerciseName, 'dos') !== false) {
        return 'Back';
    }
    
    // Shoulder exercises
    if (strpos($exerciseName, 'shoulder') !== false || 
        strpos($exerciseName, 'press') !== false || 
        strpos($exerciseName, 'epaule') !== false) {
        return 'Shoulders';
    }
    
    // Core exercises
    if (strpos($exerciseName, 'ab') !== false || 
        strpos($exerciseName, 'crunch') !== false || 
        strpos($exerciseName, 'plank') !== false || 
        strpos($exerciseName, 'abdominaux') !== false) {
        return 'Core';
    }
    
    // Default
    return 'Other';
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

function json_error($msg, $code = 400) {
    http_response_code($code);
    echo json_encode(['error' => $msg]);
    exit;
}

$user_id = $_SESSION['user_id'];

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // List workouts
    $stmt = $pdo->prepare('SELECT * FROM workouts WHERE user_id = ? ORDER BY workout_date DESC');
    $stmt->execute([$user_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $path = $_SERVER['REQUEST_URI'];
    if (strpos($path, 'log_exercise') !== false) {
        // Log exercise for a workout
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['workout_id'])) {
            json_error('Missing workout_id parameter');
        }
        
        // Set default values for missing parameters
        $exercise_name = $data['exercise_name'] ?? 'Unknown Exercise';
        $sets = isset($data['sets']) ? (int)$data['sets'] : 0;
        $reps = isset($data['reps']) ? (int)$data['reps'] : 0;
        $weight = isset($data['weight']) ? (float)$data['weight'] : 0;
        $notes = '';
        
        // Add cardio and agility to notes if present
        if (isset($data['cardio']) && $data['cardio']) {
            $notes .= 'Cardio: ' . $data['cardio'] . ' ';
        }
        if (isset($data['agility']) && $data['agility']) {
            $notes .= 'Agility: ' . $data['agility'];
        }
        // First, check if the exercise exists in our database
        $stmt = $pdo->prepare('SELECT id FROM exercises WHERE name = ?');
        $stmt->execute([$exercise_name]);
        $exercise = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $exercise_id = null;
        if (!$exercise) {
            // Create the exercise if it doesn't exist
            $stmt = $pdo->prepare('INSERT INTO exercises (name, muscle_group) VALUES (?, ?)');
            $stmt->execute([
                $exercise_name,
                determineMusclGroup($exercise_name)
            ]);
            $exercise_id = $pdo->lastInsertId();
        } else {
            $exercise_id = $exercise['id'];
        }
        
        // Now log the exercise for this workout
        $stmt = $pdo->prepare('INSERT INTO workout_exercises (workout_id, exercise_id, sets, reps, weight, notes) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $data['workout_id'],
            $exercise_id,
            $sets,
            $reps,
            $weight,
            $notes
        ]);
        
        echo json_encode(['success' => true]);
        exit;
    } elseif (strpos($path, 'log') !== false) {
        // Log workout
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['workout_date']) || !isset($data['programme'])) {
            json_error('Missing parameters for workout logging');
        }
        
        // Format the workout date and time if provided
        $workout_date = $data['workout_date'];
        if (isset($data['workout_time'])) {
            // Combine date and time for MySQL datetime format
            $workout_date = $data['workout_date'] . ' ' . $data['workout_time'];
        }
        
        $stmt = $pdo->prepare('INSERT INTO workouts (user_id, workout_date, notes, programme) VALUES (?, ?, ?, ?)');
        $stmt->execute([
            $user_id,
            $workout_date,
            $data['notes'] ?? null,
            $data['programme'] ?? null
        ]);
        $workout_id = $pdo->lastInsertId();
        echo json_encode(['success' => true, 'workout_id' => $workout_id]);
        exit;
    } elseif (strpos($path, 'delete') !== false) {
        // Delete workout
        $id = $_GET['id'] ?? null;
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM workouts WHERE id = ? AND user_id = ?');
            $stmt->execute([$id, $user_id]);
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Missing id']);
        }
        exit;
    }
    // Catch-all for unknown POST routes
    json_error('Unknown POST endpoint', 404);
}

// Catch-all for unknown methods
json_error('Method not allowed', 405);
